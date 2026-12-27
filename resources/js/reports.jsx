import { StyleProvider } from '@ant-design/cssinjs';
import { App } from 'antd';
import { lazy, StrictMode, Suspense } from 'react';
import { createRoot } from 'react-dom/client';

// Loaded only on the pages that show them.
const reports = {
    CertificateReport: lazy(() => import('./reports/CertificateReport')),
    CrawlReport: lazy(() => import('./reports/CrawlReport')),
    CronReport: lazy(() => import('./reports/CronReport')),
    DnsReport: lazy(() => import('./reports/DnsReport')),
    OpenGraph: lazy(() => import('./reports/OpenGraph')),
    RobotsReport: lazy(() => import('./reports/RobotsReport')),
    UptimeReport: lazy(() => import('./reports/UptimeReport')),
    VisualDiff: lazy(() => import('./reports/VisualDiff')),
};

document.querySelectorAll('[data-component]').forEach((element) => {
    const Report = reports[element.dataset.component];

    createRoot(element).render(
        <StrictMode>
            <StyleProvider layer>
                <App>
                    <Suspense>
                        <Report endpoint={element.dataset.endpoint} />
                    </Suspense>
                </App>
            </StyleProvider>
        </StrictMode>,
    );
});
