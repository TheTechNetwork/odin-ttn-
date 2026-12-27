import dayjs from 'dayjs';
import advancedFormat from 'dayjs/plugin/advancedFormat';

dayjs.extend(advancedFormat);

export const GREEN = '#72c040';
export const YELLOW = '#efaf41';
export const RED = '#e23c39';

export const formatDateTime = (value) => dayjs(value).format('ddd Do MMM "YY @ H:mma');

export const truncate = (text, length = 60) => {
    if (!text || text.length <= length) {
        return text ?? '';
    }

    const cut = text.slice(0, length);

    return `${cut.slice(0, cut.lastIndexOf(' ')) || cut}...`;
};
