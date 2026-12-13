document.addEventListener('DOMContentLoaded',function(){
 const d=window.member7Analytics||{};
 function chart(id,type,labels,values){const el=document.getElementById(id);if(!el||typeof Chart==='undefined')return;new Chart(el,{type,data:{labels,datasets:[{label:'Records',data:values,borderWidth:1}]},options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:type==='doughnut'}}}});}
 chart('priorityChart','doughnut',d.priorityLabels||[],d.priorityValues||[]);
 chart('statusChart','doughnut',d.statusLabels||[],d.statusValues||[]);
 chart('assetChart','doughnut',d.assetLabels||[],d.assetValues||[]);
 chart('monthlyChart','bar',d.monthLabels||[],d.monthValues||[]);
});
