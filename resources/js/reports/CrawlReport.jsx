import { DeleteOutlined, SyncOutlined } from '@ant-design/icons';
import { App, Button, Popconfirm, Table, Tag } from 'antd';
import axios from 'axios';
import { formatDateTime, truncate } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

function Details({ page }) {
    return (
        <div className="space-y-4">
            {page.response && <h4 className="heading">Response: {page.response}</h4>}
            {page.exception && <h4 className="heading">Exceptions: {page.exception}</h4>}
            {page.messages && (
                <pre className="bg-white p-6 break-words whitespace-pre-wrap shadow-sm">{page.messages}</pre>
            )}
            {page.found_on?.length > 0 && (
                <div className="rounded-md border border-gray-200 bg-white p-4">
                    <h4 className="heading mb-2">URL found on</h4>
                    <ul className="space-y-1">
                        {page.found_on.map((url) => (
                            <li key={url}>
                                <a href={url} rel="noreferrer noopener" target="_blank">
                                    {url}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

export default function CrawlReport({ endpoint }) {
    const { message } = App.useApp();
    const report = useReport(endpoint);
    const { pages = [], count = 0 } = report.report ?? {};

    const crawl = async () => {
        report.setLoading(true);

        try {
            await axios.get(`${endpoint}/scan`);
            message.success('Crawl requested, please check back soon for an update.');
        } catch (exception) {
            message.error(exception.message);
        } finally {
            report.setLoading(false);
        }
    };

    const remove = async (id) => {
        try {
            const { data } = await axios.delete(`${endpoint}/${id}/delete`);
            report.setReport(data);
        } catch (exception) {
            message.error(exception.message);
        }
    };

    const columns = [
        {
            title: 'Response',
            dataIndex: 'response',
            render: (response) => <Tag color={response.includes('200') ? 'green' : 'red'}>{response}</Tag>,
        },
        { title: 'Date found', dataIndex: 'updated_at', render: formatDateTime },
        {
            title: 'URL',
            dataIndex: 'url',
            render: (url) => (
                <a className="block max-w-lg break-all" rel="noreferrer noopener" target="_blank" href={url}>
                    {url}
                </a>
            ),
        },
        { title: 'Messages', key: 'summary', render: (_, page) => truncate(page.exception || page.messages) },
        {
            title: '',
            key: 'remove',
            render: (_, page) => (
                <Popconfirm
                    placement="left"
                    title="Are you sure you want to delete this page?"
                    onConfirm={() => remove(page.id)}
                    okText="Yes"
                    cancelText="No"
                >
                    <Button size="small" shape="circle" icon={<DeleteOutlined />} danger aria-label="Delete page" />
                </Popconfirm>
            ),
        },
    ];

    return (
        <ReportCard
            title="Crawl Report"
            report={report}
            empty={!pages.length}
            flush
            extra={
                <div className="flex items-center gap-3">
                    Showing {pages.length} pages of {count} crawled.
                    <Button onClick={crawl} loading={report.loading}>
                        Request Crawl
                    </Button>
                    <Button
                        onClick={report.refresh}
                        loading={report.loading}
                        shape="circle"
                        size="small"
                        type="primary"
                        icon={<SyncOutlined />}
                        aria-label="Refresh"
                    />
                </div>
            }
        >
            {() => (
                <Table
                    pagination={false}
                    dataSource={pages}
                    rowKey="id"
                    columns={columns}
                    expandable={{ expandedRowRender: (page) => <Details page={page} /> }}
                />
            )}
        </ReportCard>
    );
}
