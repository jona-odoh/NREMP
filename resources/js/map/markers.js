import L from 'leaflet';

const FRD_SEVERITY = {
    critical: 4,
    high: 3,
    moderate: 2,
    low: 1,
    unverified: 0,
    unassessed: 0,
};

const FRD_COLORS = {
    critical: '#E63946',
    high: '#F5A623',
    moderate: '#FFC93C',
    low: '#2ECC71',
    unverified: '#94A3B8',
    unassessed: '#94A3B8',
};

export function createMarker(community, isSelected, onClick) {
    const color = community.frd_color || FRD_COLORS[community.frd_level] || '#94A3B8';

    let borderStyle = '2px solid #FFFFFF';
    if (isSelected) {
        borderStyle = '3px solid #F5A623';
    } else if (community.ring === 'verified') {
        borderStyle = '3px solid #2D9CDB';
    } else if (community.ring === 'dashed') {
        borderStyle = '2px dashed #64748B';
    }

    const shadow = isSelected
        ? '0 0 0 4px rgba(245, 166, 35, 0.35), 0 4px 12px rgba(11, 31, 42, 0.35)'
        : '0 2px 6px rgba(11, 31, 42, 0.25)';

    const icon = L.divIcon({
        className: 'remp-community-marker',
        html: `<div style="width:24px;height:24px;border-radius:9999px;background:${color};border:${borderStyle};box-shadow:${shadow};"></div>`,
        iconSize: [24, 24],
        iconAnchor: [12, 12],
    });

    const marker = L.marker([community.lat, community.lng], {
        icon,
        frdLevel: community.frd_level || 'unassessed',
        communityId: community.id,
    });

    marker.bindTooltip(`${community.name} (${community.frd_label || 'Unassessed'})`, {
        direction: 'top',
        offset: [0, -12],
    });

    marker.on('click', () => onClick(community));

    return marker;
}

export function createClusterIcon(cluster) {
    const children = cluster.getAllChildMarkers();
    let maxSeverity = 0;
    let severityKey = 'unassessed';

    for (const child of children) {
        const level = child.options.frdLevel || 'unassessed';
        const score = FRD_SEVERITY[level] ?? 0;
        if (score > maxSeverity) {
            maxSeverity = score;
            severityKey = level;
        }
    }

    const bg = FRD_COLORS[severityKey] || '#0E4A3A';
    const count = cluster.getChildCount();

    return L.divIcon({
        className: 'remp-cluster-marker',
        html: `<div style="width:36px;height:36px;border-radius:9999px;background:${bg};color:#FFFFFF;display:flex;align-items:center;justify-content:center;font-family:'Sora',sans-serif;font-weight:700;font-size:12px;border:2px solid #FFFFFF;box-shadow:0 3px 10px rgba(11,31,42,0.3);">${count}</div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 18],
    });
}
