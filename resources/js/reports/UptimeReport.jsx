import {
    AlertOutlined,
    ApiOutlined,
    ArrowDownOutlined,
    ArrowUpOutlined,
    DislikeOutlined,
    FireOutlined,
    LikeOutlined,
    MehOutlined,
    StockOutlined,
} from '@ant-design/icons';
import { Progress, Table, Tag } from 'antd';
import {
    CategoryScale,
    Chart,
    Filler,
    LinearScale,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { Line } from 'react-chartjs-2';
import { formatDateTime, GREEN, RED, YELLOW } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

Chart.register(CategoryScale, Filler, LinearScale, LineElement, PointElement, Tooltip);

const columns = [
    {
        title: 'Recent Events',
        dataIndex: 'state',
        render: (state) => (
            <Tag
                color={state === 'up' ? 'green' : 'red'}
                icon={state === 'up' ? <ArrowUpOutlined /> : <ArrowDownOutlined />}
            >
                {state}
            </Tag>
        ),
    },
    { title: 'Time', dataIndex: 'date', render: formatDateTime },
    {
        title: 'Reason',
        dataIndex: 'reason',
        render: (reason, { state }) => <span style={{ color: state === 'up' ? GREEN : RED }}>{reason}</span>,
    },
    { title: 'Duration', dataIndex: 'duration' },
];

function Section({ icon: Icon, title, children }) {
    return (
        <section className="mb-8">
            <h4 className="heading mb-4">
                <Icon className="mr-2" /> {title}
            </h4>
            {children}
        </section>
    );
}

function Period({ percentage, label }) {
    const [Icon, color] =
        percentage >= 90 ? [LikeOutlined, GREEN] : percentage <= 50 ? [DislikeOutlined, RED] : [MehOutlined, YELLOW];

    return (
        <div className="mb-2">
            <span style={{ color }}>
                <Icon /> <strong className="text-base">{percentage}%</strong>
            </span>{' '}
            ({label})
        </div>
    );
}

function ResponseTimes({ times }) {
    // The newest comes first, and a chart reads from old to new.
    const points = [...times].reverse();
    const values = points.map(({ value }) => Number(value));

    return (
        <div className="h-64">
            <Line
                options={{
                    maintainAspectRatio: false,
                    scales: {
                        x: { display: false },
                        y: { suggestedMin: 0, suggestedMax: Math.max(...values) + 1 },
                    },
                }}
                data={{
                    labels: points.map(({ date }) => formatDateTime(date)),
                    datasets: [
                        {
                            label: 'Seconds',
                            data: values,
                            fill: true,
                            tension: 0.4,
                            backgroundColor: 'rgba(114, 192, 64, .2)',
                            borderColor: 'rgba(114, 192, 64, 1)',
                        },
                    ],
                }}
            />
        </div>
    );
}

export default function UptimeReport({ endpoint }) {
    const report = useReport(endpoint);
    const data = report.report;

    return (
        <ReportCard title="Uptime Monitor" report={report} empty={!data?.events?.length}>
            {() => (
                <>
                    <div className="grid gap-x-8 lg:grid-cols-3">
                        <div className="lg:col-span-2">
                            <Section icon={ApiOutlined} title={`Total Uptime (${data.uptime.total}%)`}>
                                <Progress size={{ height: 10 }} percent={data.uptime.total} showInfo={false} />
                            </Section>
                            <Section icon={StockOutlined} title={`Response Time (${Number(Number(data.response_time).toFixed(3))}s)`}>
                                <ResponseTimes times={data.response_times} />
                            </Section>
                        </div>
                        <div>
                            <Section icon={AlertOutlined} title="Current Status">
                                <div className="flex items-center gap-6">
                                    <Progress
                                        type="circle"
                                        size={80}
                                        percent={100}
                                        status={data.online ? 'success' : 'exception'}
                                        format={() => (
                                            <span className="font-bold">{data.online ? 'Up' : 'Down'}</span>
                                        )}
                                    />
                                    <div>
                                        <p className="heading">
                                            Has been {data.online ? 'online' : 'offline'} for a total of:
                                        </p>
                                        <p>{data.online_time}</p>
                                    </div>
                                </div>
                            </Section>
                            <Section icon={ApiOutlined} title="Uptime">
                                <Period percentage={data.uptime.day} label="last 24 hours" />
                                <Period percentage={data.uptime.week} label="last 7 days" />
                                <Period percentage={data.uptime.month} label="last 30 days" />
                            </Section>
                            <Section icon={FireOutlined} title="Last Downtime">
                                <p style={{ color: RED }}>{data.last_incident}</p>
                            </Section>
                        </div>
                    </div>
                    <Table pagination={false} dataSource={data.events} rowKey="date" columns={columns} />
                </>
            )}
        </ReportCard>
    );
}
