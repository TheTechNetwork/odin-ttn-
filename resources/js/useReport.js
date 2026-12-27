import axios from 'axios';
import { useCallback, useEffect, useState } from 'react';

/**
 * Loads a report, and loads it again on request.
 */
export default function useReport(endpoint) {
    const [report, setReport] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    const load = useCallback(
        async (params = {}) => {
            setLoading(true);

            try {
                const { data } = await axios.get(endpoint, { params });
                setReport(data || null);
                setError(null);
            } catch (exception) {
                setError(exception.response?.data?.message || exception.message);
            } finally {
                setLoading(false);
            }
        },
        [endpoint],
    );

    useEffect(() => {
        load();
    }, [load]);

    return { report, setReport, loading, setLoading, error, load, refresh: () => load({ refresh: 1 }) };
}
