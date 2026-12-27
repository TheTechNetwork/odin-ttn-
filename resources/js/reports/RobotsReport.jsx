import TextReport from './TextReport';

export default function RobotsReport({ endpoint }) {
    return <TextReport title="Robots.txt" endpoint={endpoint} field="txt" />;
}
