import './bootstrap';
import Chart from 'chart.js/auto';
function renderCharts(){document.querySelectorAll('[data-simko-chart]').forEach(canvas=>{if(Chart.getChart(canvas))return;new Chart(canvas,{type:'bar',data:JSON.parse(canvas.dataset.simkoChart),options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});});}
document.addEventListener('DOMContentLoaded',renderCharts);document.addEventListener('livewire:navigated',renderCharts);
