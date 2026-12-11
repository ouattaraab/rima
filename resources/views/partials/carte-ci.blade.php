{{-- Carte limitée à la Côte d'Ivoire : ni le zoom ni le déplacement n'en sortent.
     Usage (après Leaflet) : var map = carteCoteIvoire('idDuBloc'); --}}
<script>
    window.carteCoteIvoire = function (id) {
        var pays = L.latLngBounds([4.30, -8.65], [10.76, -2.48]);
        var map = L.map(id, { maxBounds: pays, maxBoundsViscosity: 1, zoomSnap: 0.1 });
        map.getContainer().style.background = '#fff';
        function cadrer() {
            map.invalidateSize();
            map.setMinZoom(0);
            var zoom = map.getBoundsZoom(pays);   // le pays entier tient dans le bloc
            map.setMinZoom(zoom);
            map.setView(pays.getCenter(), zoom);   // vue de départ : le pays entier
        }
        map.setView(pays.getCenter(), 7);
        cadrer();
        map.on('resize', function () { map.setMinZoom(map.getBoundsZoom(pays)); });
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            bounds: pays,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(map);
        return map;
    };
</script>
