import L from 'leaflet';

export async function loadBoundaries(map, existingLayer, url, onFeatureClick) {
    if (existingLayer) {
        map.removeLayer(existingLayer);
    }

    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        return null;
    }

    const geojson = await response.json();
    if (!geojson || !geojson.features) {
        return null;
    }

    const defaultStyle = {
        color: '#0E4A3A',
        weight: 1.5,
        fillColor: 'transparent',
        fillOpacity: 0.0,
    };

    const hoverStyle = {
        color: '#0E4A3A',
        weight: 2.5,
        fillColor: '#FFF3D0',
        fillOpacity: 0.45,
    };

    const layer = L.geoJSON(geojson, {
        style: () => defaultStyle,
        onEachFeature: (feature, featureLayer) => {
            const props = feature.properties || {};
            if (props.name) {
                featureLayer.bindTooltip(props.name, { sticky: true });
            }
            featureLayer.on('mouseover', () => featureLayer.setStyle(hoverStyle));
            featureLayer.on('mouseout', () => featureLayer.setStyle(defaultStyle));
            featureLayer.on('click', () => {
                if (onFeatureClick) {
                    onFeatureClick(props, featureLayer.getBounds());
                }
            });
        },
    });

    layer.addTo(map);
    return layer;
}
