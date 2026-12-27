import { Alert } from 'antd';
import { useEffect, useState } from 'react';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

const WIDTH = 1200;
const HEIGHT = 630;

function Preview({ image, title }) {
    const [size, setSize] = useState(null);

    if (!image) {
        return <p>No image found.</p>;
    }

    return (
        <>
            <img
                className="h-auto max-w-full shadow-lg"
                src={image}
                alt={title}
                onLoad={({ target }) => setSize({ width: target.naturalWidth, height: target.naturalHeight })}
            />
            {size && (size.width !== WIDTH || size.height !== HEIGHT) && (
                <Alert
                    className="mt-4"
                    showIcon
                    type="warning"
                    title={`Image dimensions should be: ${WIDTH}x${HEIGHT} - But provided image was ${size.width}x${size.height}`}
                />
            )}
        </>
    );
}

function Texts({ title, description, url }) {
    const warnings = [
        ['title', title, 50, 60],
        ['description', description ?? '', 100, 160],
    ]
        .filter(([, text, min, max]) => text.length < min || text.length > max)
        .map(
            ([name, text, min, max]) =>
                `The page ${name} is ${text.length} characters long - However the recommended length is between ${min} and ${max} characters.`,
        );

    return (
        <>
            <h2 className="heading mb-2 text-xl">{title}</h2>
            <p className="mb-2">{description || 'No description found.'}</p>
            {url ? (
                <a href={url} rel="noreferrer noopener" target="_blank">
                    <small>{url}</small>
                </a>
            ) : (
                <p>No URL found.</p>
            )}
            {warnings.length > 0 && (
                <Alert
                    className="mt-4"
                    showIcon
                    type="warning"
                    title={warnings.map((warning) => (
                        <p key={warning}>{warning}</p>
                    ))}
                />
            )}
        </>
    );
}

export default function OpenGraph({ endpoint }) {
    const report = useReport(endpoint);
    const site = report.report;

    useEffect(() => {
        if (site?.icon) {
            document.getElementById('favicon').href = site.icon;
        }
    }, [site]);

    return (
        <ReportCard title="Open Graph" report={report} empty={!site?.title}>
            {() => (
                <div className="grid items-center gap-8 md:grid-cols-2">
                    <div>
                        <Preview image={site.image} title={site.title} />
                    </div>
                    <div>
                        <Texts {...site} />
                    </div>
                </div>
            )}
        </ReportCard>
    );
}
