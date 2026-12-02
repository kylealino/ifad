<?php
// Leaflet (OpenStreetMap maps) and VRP's tracking script, for the pages with a map:
// Requests (route picker, a trip's tracking) and Live Tracking. Leaflet comes from
// cdnjs (allowed by FodsCsp); the tiles from tile.openstreetmap.org.
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="<?= base_url('assets/vrp/js/vrp-track.js?v=4') ?>"></script>
