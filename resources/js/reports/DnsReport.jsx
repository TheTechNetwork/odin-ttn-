import TextReport from './TextReport';

export default function DnsReport({ endpoint }) {
    return <TextReport title="DNS Records" endpoint={endpoint} field="flat" />;
}
