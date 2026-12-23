await page.evaluate(() => localStorage.removeItem('cyber_token'));
await page.reload();
await page.waitForTimeout(500);
await page.screenshot({
  path: 'C:\\Users\\babaj\\.copilot\\session-state\\1d4930a5-e72c-4afa-84b8-16334756302c\\files\\login-screen.png',
  fullPage: true,
});

const viewport = await page.evaluate(() => ({
  width: innerWidth,
  height: innerHeight,
}));
const even = (value) => Math.max(2, Math.floor(value / 2) * 2);
const scale = Math.min(1, 1280 / viewport.width);

await page.screencast.start({
  path: 'C:\\Users\\babaj\\.copilot\\session-state\\1d4930a5-e72c-4afa-84b8-16334756302c\\files\\cyber-resilience-dashboard-demo.webm',
  size: {
    width: even(viewport.width * scale),
    height: even(viewport.height * scale),
  },
});

try {
  await page.screencast.showActions();
  await page.screencast.showChapter('Sign in');
  await page.locator('input[type=email]').fill('demo@example.com');
  await page.locator('input[type=password]').fill('SmokeTest12345');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByRole('heading', { name: 'Security Dashboard' }).waitFor();
  await page.waitForTimeout(1200);

  await page.screencast.showChapter('Real dashboard');
  const body = await page.locator('body').innerText();
  if (!body.includes('Security Dashboard') || !body.includes('Total events')) {
    throw new Error('Dashboard did not render the expected metrics.');
  }
  await page.screenshot({
    path: 'C:\\Users\\babaj\\.copilot\\session-state\\1d4930a5-e72c-4afa-84b8-16334756302c\\files\\dashboard-screen.png',
    fullPage: true,
  });
  await page.waitForTimeout(2500);

  await page.screencast.showChapter('Live status');
  await page.getByText('isolation_forest_v1').waitFor();
  await page.waitForTimeout(1500);
} finally {
  await page.screencast.stop();
}
