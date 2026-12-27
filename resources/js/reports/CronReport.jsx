import { PlayCircleOutlined, StopOutlined } from '@ant-design/icons';
import { Button, InputNumber, Table, Tag } from 'antd';
import { useState } from 'react';
import { formatDateTime, GREEN, RED } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

const started = (row) => row.event === 'started';

const columns = [
    {
        title: 'Recent Events',
        dataIndex: 'event',
        render: (event, row) => (
            <Tag
                color={started(row) ? 'green' : 'red'}
                icon={started(row) ? <PlayCircleOutlined /> : <StopOutlined />}
            >
                {event}
            </Tag>
        ),
    },
    { title: 'Time', dataIndex: 'created_at', render: formatDateTime },
    {
        title: 'Payload',
        dataIndex: 'payload',
        render: (payload, row) => (
            <span style={{ color: started(row) ? GREEN : RED }}>{JSON.stringify(payload)}</span>
        ),
    },
];

export default function CronReport({ endpoint }) {
    const report = useReport(endpoint);
    const [limit, setLimit] = useState(20);
    const { events = [], total = 0, found = 0 } = report.report ?? {};

    return (
        <ReportCard
            title="Scheduled Task Events"
            report={report}
            empty={!events.length}
            flush
            extra={
                <div className="flex items-center gap-2">
                    Showing
                    <InputNumber
                        min={1}
                        max={total || undefined}
                        value={found ? Math.min(limit, total) : limit}
                        onChange={(value) => setLimit(value ?? 20)}
                        aria-label="How many events to show"
                    />
                    of {total}
                    <Button loading={report.loading} onClick={() => report.load({ limit })}>
                        Refresh
                    </Button>
                </div>
            }
        >
            {() => <Table pagination={false} dataSource={events} rowKey="id" columns={columns} />}
        </ReportCard>
    );
}
