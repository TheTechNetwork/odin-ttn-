import { Alert, Button, Card, Empty, Spin } from 'antd';

/**
 * The frame around every report, with its loading, failed and empty states.
 */
export default function ReportCard({ title, report, empty, extra, flush = false, refreshLabel = 'Refresh', children }) {
    const { loading, error, refresh } = report;

    const body = () => {
        if (loading) {
            return (
                <div className="p-6">
                    <Spin />
                </div>
            );
        }

        if (error) {
            return <Alert showIcon type="error" title="This report could not be loaded." description={error} />;
        }

        return empty ? <Empty image={Empty.PRESENTED_IMAGE_SIMPLE} description="No Data" /> : children();
    };

    return (
        <Card
            title={title}
            extra={
                extra ?? (
                    <Button loading={loading} onClick={refresh}>
                        {refreshLabel}
                    </Button>
                )
            }
            styles={flush ? { body: { padding: 0 } } : undefined}
        >
            {body()}
        </Card>
    );
}
