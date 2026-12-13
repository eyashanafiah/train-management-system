(function () {
 const d = window.member7MapData || {};
 const mapEl = document.getElementById('member7-map');
 if (!mapEl || typeof L === 'undefined') { if(mapEl) mapEl.innerHTML='Map library could not load. Check your internet connection.'; return; }
 const map = L.map(mapEl).setView([3.139,101.686],7);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19, attribution:'&copy; OpenStreetMap contributors'}).addTo(map);
 const layers = {trains:L.layerGroup().addTo(map),assets:L.layerGroup().addTo(map),zones:L.layerGroup().addTo(map)};
 (d.trains||[]).forEach(x=>{const m=L.marker([x.latitude,x.longitude]).bindPopup('<b>'+safe(x.train_code)+' · '+safe(x.train_name)+'</b><br>'+safe(x.movement_status)+'<br>'+safe(x.recorded_at));m.addTo(layers.trains);});
 (d.assets||[]).forEach(x=>{L.circleMarker([x.latitude,x.longitude],{radius:7,color:'#2563eb'}).bindPopup('<b>'+safe(x.asset_code)+'</b><br>'+safe(x.name)+'<br>'+safe(x.condition_status)).addTo(layers.assets);});
 (d.zones||[]).forEach(x=>{L.circle([x.latitude,x.longitude],{radius:Number(x.radius_m),color:x.status==='Active'?'#dc2626':'#d97706'}).bindPopup('<b>'+safe(x.zone_name)+'</b><br>'+safe(x.status)).addTo(layers.zones);});
 document.querySelectorAll('.m7-map-toolbar input').forEach(el=>el.addEventListener('change',()=>{const k=el.id.replace('show-','');if(el.checked)map.addLayer(layers[k]);else map.removeLayer(layers[k]);}));
 map.on('click',e=>{document.getElementById('zone-lat').value=e.latlng.lat.toFixed(7);document.getElementById('zone-lng').value=e.latlng.lng.toFixed(7);});
 function safe(v){return String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
})();
