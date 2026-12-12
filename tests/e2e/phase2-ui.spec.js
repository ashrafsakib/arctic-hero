import { expect, test } from '@playwright/test';
import { adminCredentials, customerCredentials, signIn } from './helpers.js';

async function expectNoHorizontalOverflow(page, label) {
    const hasOverflow = await page.evaluate(
        () => document.documentElement.scrollWidth > document.documentElement.clientWidth
    );
    expect(hasOverflow, `Unexpected horizontal overflow on ${label}`).toBe(false);
}

test.describe('Phase 2 public & customer interfaces', () => {
    test('safe-routing map, comparison charts, and explainability drawer work across viewports', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/safe-routing');

        await expect(page.getByRole('heading', { name: 'Safe-Routing Map', level: 1 })).toBeVisible();
        await expect(page.getByText(/do not guarantee the personal safety/i)).toBeVisible();
        await expectNoHorizontalOverflow(page, 'safe-routing desktop');

        // Switch comparison chart modes
        await page.getByRole('button', { name: '4-factor profile' }).click();
        await expect(page.getByText('Road surface & winter traction').first()).toBeVisible();

        await page.getByRole('button', { name: 'Risk vs. ETA' }).click();
        await expect(page.getByText('Relative travel time').first()).toBeVisible();

        // Open and close risk explainability drawer with Escape
        await page.getByRole('button', { name: 'Explain risk' }).first().click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await expect(dialog.getByText('Risk dimension scores (0–100)')).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();

        // Mobile viewport check
        await page.setViewportSize({ width: 320, height: 740 });
        await expectNoHorizontalOverflow(page, 'safe-routing mobile 320px');
    });

    test('multi-stop tourist journey planner optimizes stops and hands off to booking', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/journey-planner');

        await expect(page.getByRole('heading', { name: 'Tourist Journey Planner', level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'journey-planner desktop');

        await page.getByRole('button', { name: /Airport to City Welcome Tour/i }).click();
        await page.getByRole('button', { name: 'Optimize order' }).click();

        // Follow booking handoff link
        await page.getByRole('link', { name: /Book this multi-stop journey/i }).click();
        await expect(page).toHaveURL(/\/booking\?/);
        await expect(page.getByText(/Multi-stop itinerary attached/i)).toBeVisible();

        await page.setViewportSize({ width: 320, height: 740 });
        await page.goto('/journey-planner');
        await expectNoHorizontalOverflow(page, 'journey-planner mobile 320px');
    });

    test('customer notification center filters, marks all read, and saves preferences', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await signIn(page, customerCredentials);

        await page.getByRole('button', { name: 'Open ride notifications' }).click();
        await page.getByRole('link', { name: /Open notification center/i }).click();

        await expect(page.getByRole('heading', { name: /Notification center/i, level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'notifications desktop');

        await page.getByRole('button', { name: /Mark all read/i }).click();
        await page.getByRole('button', { name: 'Save notification preferences' }).click();
        await expect(page.getByText(/preferences saved/i)).toBeVisible();

        await page.setViewportSize({ width: 320, height: 740 });
        await expectNoHorizontalOverflow(page, 'notifications mobile 320px');
    });
});

test.describe('Phase 2 admin operational interfaces', () => {
    test('admin drivers, fleet assignments, dispatch calendar, and analytics workflows operate cleanly', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await signIn(page, adminCredentials);

        // 1. Driver Management + Quick Inspect Drawer
        await page.goto('/admin/drivers');
        await expect(page.getByRole('heading', { name: 'Drivers', level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'admin drivers desktop');
        await page.getByRole('button', { name: 'Quick inspect' }).first().click();
        await expect(page.getByRole('dialog')).toBeVisible();
        await page.keyboard.press('Escape');

        // 2. Vehicle Assignments & Maintenance Workbench
        await page.goto('/admin/fleet/assignments');
        await expect(page.getByRole('heading', { name: /Vehicle assignments/i, level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'admin fleet assignments desktop');
        await page.getByRole('tab', { name: /Maintenance schedule/i }).click();
        await expect(page.getByRole('button', { name: /\+ Schedule service/i })).toBeVisible();

        // 3. Booking Calendar & Dispatch Dashboard
        await page.goto('/admin/dispatch');
        await expect(page.getByRole('heading', { name: /Booking calendar/i, level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'admin dispatch desktop');
        await page.getByRole('button', { name: 'Week calendar' }).click();
        await page.getByRole('button', { name: 'Dispatch board' }).click();

        // 4. Business Analytics & Charts
        await page.goto('/admin/analytics');
        await expect(page.getByRole('heading', { name: /Analytics dashboard/i, level: 1 })).toBeVisible();
        await expectNoHorizontalOverflow(page, 'admin analytics desktop');
        await page.getByRole('button', { name: 'Last 7 days' }).click();
        await page.getByRole('button', { name: 'Bookings' }).click();

        // Mobile 320px overflow check across all Phase 2 admin screens
        await page.setViewportSize({ width: 320, height: 740 });
        for (const path of ['/admin/drivers', '/admin/fleet/assignments', '/admin/dispatch', '/admin/analytics']) {
            await page.goto(path);
            await expectNoHorizontalOverflow(page, `${path} mobile 320px`);
        }
    });
});
