/**
 * assets/js/charts.js — Zero-CDN HTML5 Canvas Chart Renderer
 * Purpose: Renders High-DPI Bar and Line charts with ease-out animations and interactive hover tooltips.
 * Access: Internal Dashboard
 * Security: Zero external CDNs, strict CSP script-src 'self' compliant
 */
'use strict';

window.RMSCharts = (function () {
    let tooltipEl = null;

    function getTooltip() {
        if (!tooltipEl) {
            tooltipEl = document.createElement('div');
            tooltipEl.className = 'chart-tooltip hidden';
            document.body.appendChild(tooltipEl);
        }
        return tooltipEl;
    }

    function showTooltip(e, text) {
        const tip = getTooltip();
        tip.textContent = text;
        tip.style.left = `${e.clientX + 12}px`;
        tip.style.top = `${e.clientY - 28}px`;
        tip.classList.remove('hidden');
    }

    function hideTooltip() {
        if (tooltipEl) tooltipEl.classList.add('hidden');
    }

    function setupHiDpiCanvas(canvas) {
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        const cssW = rect.width || canvas.width || 520;
        const cssH = rect.height || canvas.height || 240;
        canvas.width = Math.round(cssW * dpr);
        canvas.height = Math.round(cssH * dpr);
        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { ctx, w: cssW, h: cssH };
    }

    function drawGridAndYAxis(ctx, padLeft, padTop, padBottom, padRight, w, h, maxVal) {
        const chartH = h - padTop - padBottom;
        const steps = 4;
        const stepVal = Math.max(1, Math.ceil(maxVal / steps));
        const yMax = stepVal * steps;
        ctx.save();
        ctx.font = '11px -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';

        for (let i = 0; i <= steps; i++) {
            const val = stepVal * i;
            const y = h - padBottom - (chartH / steps) * i;

            ctx.strokeStyle = i === 0 ? '#cbd5e1' : '#e2e8f0';
            ctx.lineWidth = 1;
            ctx.setLineDash(i === 0 ? [] : [4, 4]);
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(w - padRight, y);
            ctx.stroke();

            ctx.fillStyle = '#64748b';
            ctx.fillText(String(val), padLeft - 8, y);
        }
        ctx.restore();
        return yMax;
    }

    function drawRoundedTopBar(ctx, x, y, width, height, radius) {
        const r = Math.min(radius, width / 2, height);
        ctx.beginPath();
        ctx.moveTo(x, y + height);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.lineTo(x + width - r, y);
        ctx.quadraticCurveTo(x + width, y, x + width, y + r);
        ctx.lineTo(x + width, y + height);
        ctx.closePath();
        ctx.fill();
    }

    let barAnimId = null;

    function updateStatusFilterBadge(canvas, selectedStatus, onBarClick) {
        const card = canvas.closest('.chart-card');
        if (!card) return;
        const header = card.querySelector('h3');
        if (!header) return;
        const existing = header.querySelector('.chart-filter-badge');
        if (existing) existing.remove();

        if (!selectedStatus) return;
        const label = selectedStatus === 'pending_review' ? 'Pending & In Review' : selectedStatus;
        const badge = document.createElement('button');
        badge.type = 'button';
        badge.className = 'chart-filter-badge';
        badge.textContent = `Filtered: ${label} ×`;
        badge.title = 'Click to clear status filter';
        badge.addEventListener('click', () => {
            if (onBarClick) onBarClick(selectedStatus);
        });
        header.appendChild(badge);
    }

    function drawBarChart(canvasId, items, selectedStatus = '', onBarClick = null) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.getContext) return;

        updateStatusFilterBadge(canvas, selectedStatus, onBarClick);

        let visibleItems = items || [];
        if (selectedStatus === 'pending_review') {
            visibleItems = visibleItems.filter((i) => i.status === 'Pending' || i.status === 'In Review');
        } else if (selectedStatus) {
            visibleItems = visibleItems.filter((i) => i.status === selectedStatus);
        }

        const { ctx, w, h } = setupHiDpiCanvas(canvas);
        if (barAnimId) cancelAnimationFrame(barAnimId);

        if (!visibleItems.length) {
            ctx.clearRect(0, 0, w, h);
            ctx.fillStyle = '#486581';
            ctx.font = '13px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('No data available', w / 2, h / 2);
            return;
        }

        const padLeft = 42;
        const padBottom = 34;
        const padTop = 20;
        const padRight = 16;
        const chartW = w - padLeft - padRight;
        const chartH = h - padTop - padBottom;

        const total = (items || []).reduce((sum, i) => sum + (parseInt(i.cnt, 10) || 0), 0);
        const maxVal = Math.max(...visibleItems.map((i) => parseInt(i.cnt, 10) || 0), 1);

        const barW = Math.max(24, Math.min(56, (chartW / visibleItems.length) * 0.55));
        const gap = (chartW - barW * visibleItems.length) / Math.max(visibleItems.length, 1);
        const colors = ['#1e3a5f', '#0284c7', '#166534', '#92400e', '#991b1b', '#4f46e5'];

        const startTime = performance.now();
        const duration = 250;
        let hitBoxes = [];

        function renderFrame(now) {
            const elapsed = now - startTime;
            const t = Math.min(1, elapsed / duration);
            const ease = 1 - Math.pow(1 - t, 3); // Ease-out cubic

            ctx.clearRect(0, 0, w, h);
            const yMax = drawGridAndYAxis(ctx, padLeft, padTop, padBottom, padRight, w, h, maxVal);
            hitBoxes = [];

            visibleItems.forEach((item, idx) => {
                const val = parseInt(item.cnt, 10) || 0;
                const fullBarH = (val / yMax) * chartH;
                const barH = fullBarH * ease;
                const x = padLeft + gap / 2 + idx * (barW + gap);
                const y = h - padBottom - barH;

                ctx.fillStyle = colors[idx % colors.length];
                drawRoundedTopBar(ctx, x, y, barW, barH, 5);

                if (t > 0.6) {
                    ctx.fillStyle = '#102a43';
                    ctx.font = 'bold 11px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText(String(val), x + barW / 2, y - 6);
                }

                ctx.fillStyle = '#486581';
                ctx.font = '11px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(String(item.status || '').slice(0, 12), x + barW / 2, h - padBottom + 16);

                const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                hitBoxes.push({ x, y: h - padBottom - fullBarH, w: barW, h: fullBarH, status: item.status, label: `${item.status}: ${val} (${pct}%)` });
            });

            if (t < 1) {
                barAnimId = requestAnimationFrame(renderFrame);
            }
        }

        barAnimId = requestAnimationFrame(renderFrame);

        canvas.onmousemove = (e) => {
            const rect = canvas.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            const hit = hitBoxes.find((b) => mx >= b.x && mx <= b.x + b.w && my >= b.y && my <= b.y + b.h);
            canvas.style.cursor = hit && onBarClick ? 'pointer' : 'default';
            if (hit) showTooltip(e, hit.label);
            else hideTooltip();
        };
        canvas.onmouseleave = hideTooltip;
        canvas.onclick = (e) => {
            if (!onBarClick) return;
            const rect = canvas.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            const hit = hitBoxes.find((b) => mx >= b.x && mx <= b.x + b.w && my >= b.y && my <= b.y + b.h);
            if (hit) onBarClick(hit.status);
        };
    }

    function drawLineChart(canvasId, items) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.getContext) return;
        const { ctx, w, h } = setupHiDpiCanvas(canvas);
        ctx.clearRect(0, 0, w, h);

        if (!items || !items.length) {
            ctx.fillStyle = '#486581';
            ctx.font = '13px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('No trend data available', w / 2, h / 2);
            return;
        }

        const padLeft = 42;
        const padBottom = 34;
        const padTop = 20;
        const padRight = 24;
        const chartW = w - padLeft - padRight;
        const chartH = h - padTop - padBottom;

        const total = items.reduce((sum, i) => sum + (parseInt(i.cnt, 10) || 0), 0);
        const maxVal = Math.max(...items.map((i) => parseInt(i.cnt, 10) || 0), 1);

        drawGridAndYAxis(ctx, padLeft, padTop, padBottom, padRight, w, h, maxVal);

        const stepX = items.length > 1 ? chartW / (items.length - 1) : 0;
        const points = items.map((item, idx) => {
            const val = parseInt(item.cnt, 10) || 0;
            const x = items.length === 1 ? padLeft + chartW / 2 : padLeft + idx * stepX;
            const y = h - padBottom - (val / maxVal) * chartH;
            const pct = total > 0 ? Math.round((val / total) * 100) : 0;
            return { x, y, val, label: item.month_key, tip: `${item.month_key}: ${val} (${pct}%)` };
        });

        // Subtle gradient area fill
        const grad = ctx.createLinearGradient(0, padTop, 0, h - padBottom);
        grad.addColorStop(0, 'rgba(30, 58, 95, 0.22)');
        grad.addColorStop(1, 'rgba(30, 58, 95, 0.01)');

        ctx.beginPath();
        ctx.moveTo(points[0].x, h - padBottom);
        points.forEach((pt) => ctx.lineTo(pt.x, pt.y));
        ctx.lineTo(points[points.length - 1].x, h - padBottom);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        // Line
        ctx.strokeStyle = '#1e3a5f';
        ctx.lineWidth = 2.5;
        ctx.beginPath();
        points.forEach((pt, idx) => {
            if (idx === 0) ctx.moveTo(pt.x, pt.y);
            else ctx.lineTo(pt.x, pt.y);
        });
        ctx.stroke();

        // Points & Labels
        points.forEach((pt) => {
            ctx.fillStyle = '#ffffff';
            ctx.strokeStyle = '#1e3a5f';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(pt.x, pt.y, 4.5, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();

            ctx.fillStyle = '#102a43';
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(String(pt.val), pt.x, pt.y - 9);

            ctx.fillStyle = '#486581';
            ctx.font = '11px sans-serif';
            ctx.fillText(String(pt.label), pt.x, h - padBottom + 16);
        });

        canvas.onmousemove = (e) => {
            const rect = canvas.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            const hit = points.find((pt) => Math.hypot(mx - pt.x, my - pt.y) <= 14);
            if (hit) showTooltip(e, hit.tip);
            else hideTooltip();
        };
        canvas.onmouseleave = hideTooltip;
    }

    return { drawBarChart, drawLineChart };
})();
