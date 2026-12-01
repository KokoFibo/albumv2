const GB = 1073741824, MB = 1048576;
/** "1.2 GB", "34.5 MB", "812 KB" */
export const size = (n) => (n >= GB ? `${(n / GB).toFixed(1)} GB` : n >= MB ? `${(n / MB).toFixed(1)} MB` : `${Math.round((n || 0) / 1024)} KB`);
export const bytes = size;
export const gb = (n) => (n / GB).toFixed(1);
export const pct = (a, b) => Math.min(100, ((a || 0) / (b || 1)) * 100);
export const day = (s) => (s ? String(s).slice(0, 10) : '—');
export const shortDate = (d) => new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
export const monthYear = (d) => new Date(d).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
export const when = (d) => (d ? new Date(d).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—');
export function ago(d) {
    if (!d) return 'never';
    const s = Math.max(0, (Date.now() - new Date(d).getTime()) / 1000);
    if (s < 60) return 'just now';
    if (s < 3600) return `${Math.floor(s / 60)} min ago`;
    if (s < 86400) return `${Math.floor(s / 3600)} h ago`;
    return `${Math.floor(s / 86400)} d ago`;
}
export const statusStyle = { Active: 'bg-emerald-500/15 text-emerald-600', Accepted: 'bg-emerald-500/15 text-emerald-600', Pending: 'bg-amber-500/15 text-amber-600', Suspended: 'bg-amber-500/15 text-amber-600', Expired: 'bg-slate-500/15 text-muted', Revoked: 'bg-red-500/15 text-red-600', Disabled: 'bg-red-500/15 text-red-600' };
export const cap = (s) => s[0].toUpperCase() + s.slice(1);
