const puppeteer = require('puppeteer');
const { spawn } = require('child_process');
const path = require('path');
const fs = require('fs');

// Simple convenience: ensure build exists and then serve dist/pavtibook
async function run() {
    try {
        console.log('Building frontend (production)... this may take a moment');
        await execCmd('npm', ['--prefix', 'frontend', 'run', 'build']);

        const distPath = path.join(__dirname, '..', '..', 'frontend', 'dist', 'pavtibook');
        if (!fs.existsSync(distPath)) {
            console.error('Build output not found at', distPath);
            process.exit(1);
        }

        console.log('Starting static server at', distPath);
        // start http-server on port 4202
        const server = spawn('npx', ['http-server', distPath, '-p', '4202', '--silent'], {
            stdio: ['ignore', 'pipe', 'pipe']
        });

        server.stdout.on('data', d => console.log('[http-server]', d.toString().trim()));
        server.stderr.on('data', d => console.error('[http-server]', d.toString().trim()));

        // Wait a short time for server to be ready
        await new Promise(r => setTimeout(r, 1500));

        // Launch puppeteer and intercept API requests to supply fixture
        const browser = await puppeteer.launch({ args: ['--no-sandbox', '--disable-setuid-sandbox'] });
        const page = await browser.newPage();

        // Intercept network requests to mock /api/invoice/1
        await page.setRequestInterception(true);
        page.on('request', interceptedRequest => {
            const url = interceptedRequest.url();
            if (url.includes('/api/invoice/1')) {
                const fixture = require('./fixtures/invoice_fixture.json');
                interceptedRequest.respond({
                    status: 200,
                    contentType: 'application/json',
                    body: JSON.stringify({ success: true, data: fixture })
                });
            } else {
                interceptedRequest.continue();
            }
        });

        const targetUrl = 'http://localhost:4202/print/invoice/1';
        console.log('Opening', targetUrl);
        await page.goto(targetUrl, { waitUntil: 'networkidle0', timeout: 60000 });

        // Give the page a moment to render styles for print (fonts, images)
        await page.waitForTimeout(1000);

        // Run DOM assertions for right border and alignment
        const check = await page.evaluate(() => {
            const container = document.querySelector('.invoice-container');
            if (!container) return { ok: false, reason: 'Missing .invoice-container' };
            const style = window.getComputedStyle(container);
            const borderRight = parseFloat(style.borderRightWidth) || parseFloat(style.borderWidth) || 0;
            const rect = container.getBoundingClientRect();
            const section = document.querySelector('.section-box');
            const sectionRect = section ? section.getBoundingClientRect() : null;
            const table = document.querySelector('.invoice-items-table');
            const tableRect = table ? table.getBoundingClientRect() : null;
            return {
                ok: true,
                borderRight,
                rectWidth: rect.width,
                sectionWidth: sectionRect ? sectionRect.width : null,
                tableWidth: tableRect ? tableRect.width : null
            };
        });

        console.log('DOM print check', check);
        if (!check.ok) {
            throw new Error('DOM check failed: ' + check.reason);
        }
        if ((check.borderRight || 0) <= 0) {
            throw new Error('Right-side border not visible (border width ' + check.borderRight + ')');
        }
        if (check.tableWidth && Math.abs(check.rectWidth - check.tableWidth) > 8) {
            throw new Error('Table width does not align with container (container ' + Math.round(check.rectWidth) + ', table ' + Math.round(check.tableWidth) + ')');
        }


        // Also take a screenshot for quick visual diff
        const screenshotPath = path.join(__dirname, 'invoice_print_snapshot.png');
        await page.screenshot({ path: screenshotPath, fullPage: true });

        // Generate PDF (A4) for review
        const pdfPath = path.join(__dirname, 'invoice_print_snapshot.pdf');
        await page.pdf({ path: pdfPath, format: 'A4', printBackground: true });

        console.log('PDF and screenshot generated. Cleaning up...');
        await browser.close();

        server.kill('SIGTERM');

        // Basic check that PDF exists and size > 0
        const stats = fs.statSync(pdfPath);
        if (stats.size > 2000) {
            console.log('Snapshot test passed: PDF size =', stats.size);
            process.exit(0);
        } else {
            console.error('Snapshot PDF was generated but seems too small:', stats.size);
            process.exit(2);
        }
    } catch (e) {
        console.error('Error during visual test:', e);
        process.exit(3);
    }
}

function execCmd(cmd, args) {
    return new Promise((resolve, reject) => {
        const p = spawn(cmd, args, { stdio: 'inherit' });
        p.on('close', code => (code === 0 ? resolve() : reject(new Error(cmd + ' ' + args.join(' ') + ' exited with ' + code))));
    });
}

run();
