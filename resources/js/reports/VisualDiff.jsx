import { ExportOutlined } from '@ant-design/icons';
import { Button } from 'antd';
import { useState } from 'react';
import { formatDateTime } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

function Difference({ difference }) {
    const [expanded, setExpanded] = useState(false);

    const images = [
        { src: difference.current, title: 'Current Screenshot' },
        { src: difference.previous, title: 'Previous Screenshot' },
        { src: difference.diff, title: 'Differences' },
    ];

    return (
        <div>
            <div className="flex items-center justify-between">
                <Button target="_blank" href={difference.url} icon={<ExportOutlined />}>
                    {difference.url}
                </Button>
                <div>
                    Found on <strong>{formatDateTime(difference.date)}</strong>
                </div>
            </div>
            <div
                className="mt-8 grid grid-cols-3 gap-4 overflow-hidden"
                style={{ maxHeight: expanded ? undefined : 400 }}
            >
                {images.map((image) => (
                    <div key={image.title}>
                        <h3 className="heading mb-4">{image.title}</h3>
                        <a target="_blank" rel="noreferrer" href={image.src}>
                            <img loading="lazy" className="h-auto max-w-full" src={image.src} alt={image.title} />
                        </a>
                    </div>
                ))}
            </div>
            <div className="mt-8 text-center">
                <Button type="primary" onClick={() => setExpanded(!expanded)}>
                    {expanded ? 'Click to collapse' : 'Expand to see full screenshot'}
                </Button>
            </div>
        </div>
    );
}

export default function VisualDiff({ endpoint }) {
    const report = useReport(endpoint);
    const differences = report.report ?? [];

    return (
        <ReportCard
            title="Visual Differences"
            report={report}
            empty={!differences.length}
            refreshLabel="Refresh (This will take a while)"
        >
            {() => (
                <div className="space-y-12">
                    {differences.map((difference) => (
                        <Difference key={difference.url} difference={difference} />
                    ))}
                </div>
            )}
        </ReportCard>
    );
}
