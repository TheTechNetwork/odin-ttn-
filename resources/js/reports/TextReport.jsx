import ReactDiffViewer from 'react-diff-viewer-continued';
import { formatDateTime } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

/**
 * Compares the last two scans of a text, side by side.
 */
export default function TextReport({ title, endpoint, field }) {
    const report = useReport(endpoint);
    const { now, previous } = report.report ?? {};

    return (
        <ReportCard title={title} report={report} empty={!now}>
            {() => (
                <>
                    <div className="mb-3 flex">
                        {previous && (
                            <h3 className="heading w-1/2">Before ({formatDateTime(previous.created_at)})</h3>
                        )}
                        <h3 className="heading w-1/2">Now ({formatDateTime(now.created_at)})</h3>
                    </div>
                    <ReactDiffViewer
                        oldValue={previous?.[field] ?? ''}
                        newValue={now[field] ?? ''}
                        splitView
                        showDiffOnly={false}
                    />
                </>
            )}
        </ReportCard>
    );
}
