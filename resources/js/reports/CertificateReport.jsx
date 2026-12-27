import { CheckCircleOutlined, CloseCircleOutlined } from '@ant-design/icons';
import { App, Progress, Tag } from 'antd';
import { useEffect } from 'react';
import { formatDateTime, GREEN, RED, YELLOW } from '../helpers';
import ReportCard from '../ReportCard';
import useReport from '../useReport';

const gradeColor = (grade) => {
    if (grade.startsWith('A')) {
        return GREEN;
    }

    return ['B', 'C', 'N/A'].includes(grade) ? YELLOW : RED;
};

function Fact({ label, children }) {
    return (
        <div>
            <div className="mb-2 font-bold">{label}</div>
            {children}
        </div>
    );
}

function Answer({ yes, good }) {
    const Icon = yes ? CheckCircleOutlined : CloseCircleOutlined;

    return (
        <div className="flex items-center gap-2.5" style={{ color: good ? GREEN : RED }}>
            <Icon className="text-xl" /> {yes ? 'Yes' : 'No'}
        </div>
    );
}

export default function CertificateReport({ endpoint }) {
    const { notification } = App.useApp();
    const report = useReport(endpoint);
    const scan = report.report;

    useEffect(() => {
        if (scan?.state) {
            notification.warning({ title: 'SSL Checker', description: scan.state, placement: 'bottomRight' });
        }
    }, [notification, scan]);

    return (
        <ReportCard title="SSL Report" report={report} empty={!scan?.issuer}>
            {() => (
                <div className="grid gap-8 md:grid-cols-4">
                    <div className="space-y-4">
                        <Progress
                            type="circle"
                            percent={100}
                            strokeColor={gradeColor(scan.grade)}
                            format={() => (
                                <span
                                    className={`${scan.grade === 'N/A' ? 'text-3xl' : 'text-5xl'} font-bold`}
                                    style={{ color: gradeColor(scan.grade) }}
                                >
                                    {scan.grade}
                                </span>
                            )}
                        />
                        <Fact label="Issued By:">{scan.issuer}</Fact>
                        <Fact label="Issued On:">{formatDateTime(scan.valid_from)}</Fact>
                    </div>
                    <div className="space-y-5 md:col-span-3">
                        <div>
                            <h4 className="heading mb-2">Primary Domain</h4>
                            <Tag color="green">{scan.domain}</Tag>
                        </div>
                        <div>
                            <h4 className="heading mb-2">Additional Domains</h4>
                            <div className="flex flex-wrap gap-2">
                                {(scan.additional_domains ?? []).map((domain) => (
                                    <Tag key={domain} onDoubleClick={() => window.open(`https://${domain}`)}>
                                        {domain}
                                    </Tag>
                                ))}
                            </div>
                        </div>
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Fact label="Expires At:">{formatDateTime(scan.valid_to)}</Fact>
                            <Fact label="Valid Certificate:">
                                <Answer yes={scan.was_valid} good={scan.was_valid} />
                            </Fact>
                            <Fact label="Expires In:">{scan.expires_in}</Fact>
                            <Fact label="Has Expired:">
                                <Answer yes={scan.did_expire} good={!scan.did_expire} />
                            </Fact>
                        </div>
                    </div>
                </div>
            )}
        </ReportCard>
    );
}
