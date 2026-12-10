/* Initialisation tardive : les bibliotheques du gabarit de base sont deja chargees.
   Repli SVG autonome si le CDN ApexCharts est inaccessible. Aucune donnee injectee en HTML. */
(() => {
    'use strict';
    const ns = 'http://www.w3.org/2000/svg';
    const svgElement = (tag, attrs, text) => {
        const el = document.createElementNS(ns, tag);
        Object.entries(attrs || {}).forEach(([key,value]) => el.setAttribute(key, String(value)));
        if (text !== undefined) el.textContent = String(text);
        return el;
    };
    function nativeChart(host, options) {
        host.replaceChildren();
        const rawSeries = options.series || [];
        const series = rawSeries.length && rawSeries.every(v=>typeof v==='number') ? [{name:'Total',data:rawSeries}] : rawSeries;
        const categories = options.xaxis?.categories || options.labels || [];
        if (!series.length || !categories.length || !series.some(s => Array.isArray(s.data))) {
            const message = document.createElement('p');
            message.className = 'tdb-note'; message.textContent = 'Aucune donnée pour cette période.';
            host.append(message); return;
        }
        const colors = options.colors?.length ? options.colors : ['#54756b','#b39674','#5c7892'];
        const grouped = options.xaxis?.group?.groups || [];
        const width = Math.max(560, categories.length * (grouped.length ? 115 : 54) + (grouped.length ? 150 : 0)), height = grouped.length ? 430 : 330;
        const left = 70, right = grouped.length ? 170 : 20, top = 18, bottom = grouped.length ? 175 : 105;
        const plotW = width-left-right, plotH = height-top-bottom;
        const numbers = series.flatMap(s => s.data.map(v => Number(v) || 0));
        const maximum = Math.max(1, ...numbers) * 1.08;
        const minimum = Math.min(0, ...numbers) * 1.08;
        const step = plotW/(categories.length + Math.max(0,grouped.length-1)*.8);
        const slots=categories.map((_,i)=>i);let accumulated=0;
        grouped.forEach((group,gi)=>{for(let j=0;j<group.cols;j++)slots[accumulated+j]=accumulated+j+gi*.8;accumulated+=group.cols;});
        const x = i => left + step*(slots[i]+.5);
        const y = value => top+plotH-(((Number(value)||0)-minimum)/(maximum-minimum))*plotH;
        const svg = svgElement('svg', {viewBox:`0 0 ${width} ${height}`,width,height,role:'img','aria-label':host.closest('.tdb-card, .panneau')?.querySelector('h2')?.textContent || 'Graphique'});
        svg.style.maxWidth = 'none';svg.style.display='block';
        const wrapper = document.createElement('div');wrapper.style.overflowX='auto';wrapper.append(svg);
        const formatter = new Intl.NumberFormat('fr-FR',{maximumFractionDigits:1});
        for (let i=0;i<=4;i++) {
            const value=minimum+(maximum-minimum)*i/4, yy=y(value);
            svg.append(svgElement('line',{x1:left,y1:yy,x2:width-right,y2:yy,stroke:'#e1e7e4'}));
            svg.append(svgElement('text',{x:left-8,y:yy+4,'text-anchor':'end','font-size':10,fill:'#5b6460'},formatter.format(value)));
        }
        categories.forEach((category,i)=>svg.append(svgElement('text',{x:x(i),y:top+plotH+15,transform:`rotate(35 ${x(i)} ${top+plotH+15})`,'font-size':11,fill:'#4b5550'},category)));
        const bars = ['bar','donut','pie'].includes(options.chart?.type);
        series.forEach((serie,si)=>{
            const color=colors[si%colors.length];
            if (bars) {
                const barW=Math.max(2,step*.75/series.length);
                serie.data.forEach((value,i)=>{
                    if (value === null || value === undefined) return;
                    const visibleSeries = series.filter(s=>s.data[i] !== null && s.data[i] !== undefined);
                    const bw = grouped.length ? step/visibleSeries.length : barW;
                    const offset = grouped.length ? visibleSeries.indexOf(serie) : si;
                    const yy=y(value),bar=svgElement('rect',{x:left+step*slots[i]+(grouped.length?0:step*.125)+offset*bw,y:Math.min(yy,y(0)),width:grouped.length?bw:bw-1,height:Math.abs(y(0)-yy),fill:grouped.length && series.length===1?colors[i%colors.length]:color,rx:grouped.length?0:2});
                    bar.append(svgElement('title',{},`${categories[i]} — ${serie.name}: ${formatter.format(Number(value)||0)}`));svg.append(bar);
                });
            } else {
                svg.append(svgElement('polyline',{points:serie.data.map((v,i)=>`${x(i)},${y(v)}`).join(' '),fill:'none',stroke:color,'stroke-width':2.5}));
                serie.data.forEach((v,i)=>{const point=svgElement('circle',{cx:x(i),cy:y(v),r:3,fill:color});point.append(svgElement('title',{},`${categories[i]} — ${serie.name}: ${formatter.format(Number(v)||0)}`));svg.append(point);});
            }
        });
        let start = 0;
        grouped.forEach(group=>{
            const x1=left+step*slots[start], x2=x1+step*group.cols;
            svg.append(svgElement('line',{x1:x1+5,y1:height-35,x2:x2-5,y2:height-35,stroke:'#64748b','stroke-width':2}));
            svg.append(svgElement('text',{x:(x1+x2)/2,y:height-15,'text-anchor':'middle','font-size':12,'font-weight':700,fill:'#334155'},group.title));
            start+=group.cols;
        });
        host.append(wrapper);
        const legend=document.createElement('div');legend.className='tdb-note';
        const legendSeries=grouped.length && series.length===1?[{name:'Déblocage : solde (kg)',color:'#1d4ed8'},{name:'Exécution : consommation (kg)',color:'#0f766e'}]:series.map((serie,i)=>({name:serie.name,color:colors[i%colors.length]}));
        legendSeries.forEach(serie=>{const label=document.createElement('span');label.style.color=serie.color;label.style.marginRight='14px';label.textContent='■ '+serie.name;legend.append(label);});host.append(legend);
        const details=document.createElement('details'),summary=document.createElement('summary');summary.textContent='Voir les valeurs';details.append(summary);
        const table=document.createElement('table');table.className='table table-sm';table.dataset.pagination='off';
        const head=document.createElement('thead'),tr=document.createElement('tr');
        ['Période / catégorie',...series.map(s=>s.name)].forEach(value=>{const th=document.createElement('th');th.textContent=value;tr.append(th);});head.append(tr);table.append(head);
        const body=document.createElement('tbody');categories.forEach((category,i)=>{const row=document.createElement('tr');[category,...series.map(s=>s.data[i] === null ? '—' : formatter.format(Number(s.data[i])||0))].forEach(value=>{const cell=document.createElement('td');cell.textContent=value;row.append(cell);});body.append(row);});table.append(body);details.append(table);host.append(details);
    }
    window.CitracGraphiqueNatif = nativeChart;
    const node = document.getElementById('tdb-graphiques-donnees');
    if (!node) return;
    let graphs;
    try { graphs = JSON.parse(node.dataset.graphiques || '{}'); }
    catch { node.hidden = false; node.textContent = 'Données des graphiques illisibles.'; return; }
    async function draw() {
        for (const [id, options] of Object.entries(graphs || {})) {
            const host=document.getElementById(id);if (!host) continue;
            try {
                host.replaceChildren();
                if (typeof window.ApexCharts === 'function') {
                    const chart = new window.ApexCharts(host, options);
                    try { await chart.render(); }
                    catch { try { chart.destroy(); } catch {} nativeChart(host, options); }
                } else nativeChart(host, options);
                host.dataset.chartReady='1';
            } catch {
                const message=document.createElement('p');message.className='tdb-error';message.textContent='Ce graphique n’a pas pu être affiché. Les autres graphiques restent disponibles.';host.replaceChildren(message);
            }
        }
    }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',draw,{once:true}); else draw();
})();
