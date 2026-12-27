import './page';

// React and its components are only needed where there is a report to show.
if (document.querySelector('[data-component]')) {
    import('./reports.jsx');
}
