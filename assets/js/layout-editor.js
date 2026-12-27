(function () {
    'use strict';
    const $ = id => document.getElementById(id);
    const data = JSON.parse($('plot31a-layout-data').textContent);
    const copy = obj => JSON.parse(JSON.stringify(obj));
    const items = new Map(data.features.map(f => [f.id, f]));
    const dirty = new Set();
    const svg = $('plot31a-editor-svg'), layer = $('plot31a-editor-features');
    const baseViewBox=(svg.getAttribute('viewBox')||'-76 -58 1942 690').trim().split(/\s+/).map(Number);
    const select = $('plot31a-feature-select'), panel = $('plot31a-feature-panel');
    const add = $('plot31a-add-feature'), warn = $('plot31a-layout-warning');
    const save = $('plot31a-save-layout'), reset = $('plot31a-reset-layout');
    const fields = Object.fromEntries(['x','y','w','h','angle'].map(k => [k,$('plot31a-field-'+k)]));
    const slider = $('plot31a-angle-slider'), confirm = $('plot31a-confirm-size');
    const rows = Array.from(document.querySelectorAll('.plot31a-opening-edge')).map((edge,i) => ({
        edge, offset: document.querySelectorAll('.plot31a-opening-offset')[i], width: document.querySelectorAll('.plot31a-opening-width')[i],
        hinge: document.querySelectorAll('.plot31a-opening-hinge')[i], swing: document.querySelectorAll('.plot31a-opening-swing')[i],
        swingAngle: document.querySelectorAll('.plot31a-opening-angle')[i]
    }));
    let active = null, drag = null, submitting = false;
    const ns = 'http://www.w3.org/2000/svg';
    function el(tag, attrs, txt) {
        const node = document.createElementNS(ns,tag);
        for(const [k,v] of Object.entries(attrs)) node.setAttribute(k,String(v));
        if(txt !== undefined) node.textContent=txt;
        return node;
    }
    function bounds(f) {
        const r=f.angle*Math.PI/180, c=Math.abs(Math.cos(r)), s=Math.abs(Math.sin(r));
        return [c*f.w+s*f.h,s*f.w+c*f.h];
    }
    function limit(f) {
        const [bw,bh]=bounds(f);
        return [1800-Math.ceil(bw-1e-7),570-Math.ceil(bh-1e-7)];
    }
    function clamp(f) {
        const [mx,my]=limit(f);
        if(mx>=0 && my>=0) {
            f.x=Math.max(0,Math.min(mx,Math.round(f.x)));
            f.y=Math.max(0,Math.min(my,Math.round(f.y)));
        }
    }
    const whole = (v,min,max) => Number.isInteger(v)&&v>=min&&v<=max;
    // The database always uses physical (unrotated) edges. The editor shows the
    // nearest map-facing direction, with offsets measured from the visible top/left.
    const sides=['top','right','bottom','left'];
    function mapQuarter(f) {
        if(whole(f.angle,0,359))f.sideQuarter=Math.floor((f.angle+45)/90)%4;
        return f.sideQuarter||0;
    }
    function localEdgeLength(edge,f) {return ['top','bottom'].includes(edge)?f.w:f.h;}
    function reversedOffset(edge,q) {
        return ['top','bottom'].includes(edge)?q>=2:q===1||q===2;
    }
    function openingOffset(edge,offset,width,f,q) {
        return reversedOffset(edge,q)?localEdgeLength(edge,f)-offset-width:offset;
    }
    function mapHinge(hinge,edge,q) {return reversedOffset(edge,q)?(hinge==='end'?'start':'end'):(hinge==='end'?'end':'start');}
    function toMapOpening(o,f) {
        const q=mapQuarter(f),i=sides.indexOf(o.edge);
        if(i<0)return o;
        return {edge:sides[(i+q)%4],offset:openingOffset(o.edge,o.offset,o.width,f,q),width:o.width,hinge:mapHinge(o.hinge,o.edge,q),swing:o.swing||'inward',swing_angle:o.swing==='both'?90:(o.swing_angle||90)};
    }
    function toLocalOpening(o,f) {
        const q=mapQuarter(f),i=sides.indexOf(o.edge);
        const edge=sides[(i-q+4)%4];
        return {edge,offset:openingOffset(edge,o.offset,o.width,f,q),width:o.width,hinge:mapHinge(o.hinge,edge,q),swing:o.swing,swing_angle:o.swing==='both'?90:o.swing_angle};
    }
    function fillOpeningRows(f) {
        rows.forEach((r,i)=>{
            const o=f.openings[i]?toMapOpening(f.openings[i],f):null;
            r.edge.value=o?.edge||'';
            r.offset.value=o?(Number.isFinite(o.offset)?o.offset:''):0;
            r.width.value=o?(Number.isFinite(o.width)?o.width:''):65;
            r.hinge.value=o?.hinge||'start';
            r.swing.value=o?.swing||'inward';
            r.swingAngle.value=String(o?.swing_angle||90);
            r.swingAngle.disabled=['both','none'].includes(r.swing.value);
        });
    }
    function openingOK(o,f) {
        return sides.includes(o.edge) && ['start','end'].includes(o.hinge||'start') && ['inward','outward','both','none'].includes(o.swing||'inward') && [90,180].includes(o.swing_angle||90) && whole(o.offset,0,1800) &&
            whole(o.width,1,1800) && o.offset+o.width <= (['top','bottom'].includes(o.edge)?f.w:f.h);
    }
    function issue(f) {
        if (!f.placed) return '';
        if(!whole(f.w,1,1800)||!whole(f.h,1,1800)||!whole(f.angle,0,359)) return 'Enter a positive footprint and rotation between 0 and 359 degrees.';
        const [mx,my]=limit(f);
        if(mx<0||my<0) return 'Feature is too large for the plot at this angle.';
        if(!whole(f.x,0,mx)||!whole(f.y,0,my)) return 'Move the feature inside the plot.';
        if(f.openings.some(o=>!openingOK(o,f))) return 'An opening is incomplete or extends beyond its edge.';
        return '';
    }
    function drawSwing(g,x1,y1,x2,y2,o) {
        const swing=o.swing||'inward';
        if(swing==='none')return;
        const end=o.hinge==='end', hx=end?x2:x1,hy=end?y2:y1,lx=end?x1:x2,ly=end?y1:y2;
        const radius=Math.hypot(lx-hx,ly-hy),normal={top:[0,1],right:[-1,0],bottom:[0,-1],left:[1,0]}[o.edge];
        if(!radius||!normal)return;
        for(const direction of (swing==='both'?['inward','outward']:[swing])){
            const sign=direction==='outward'?-1:1, nx=normal[0]*sign,ny=normal[1]*sign;
            const angle=swing==='both'?90:(o.swing_angle||90);
            const ox=angle===180?2*hx-lx:hx+nx*radius,oy=angle===180?2*hy-ly:hy+ny*radius;
            const sweep=(lx-hx)*ny-(ly-hy)*nx>0?1:0;
            const d='M'+lx+' '+ly+'A'+radius+' '+radius+' 0 0 '+sweep+' '+ox+' '+oy+' M'+hx+' '+hy+'L'+ox+' '+oy;
            g.append(el('path',{d,fill:'none',stroke:'#35678d','stroke-width':2.5,'pointer-events':'none'}));
        }
    }
    // Clockwise plot-coordinate segments; matching opposite full edges open between cages.
    function cageEdges(f) {
        const [bw,bh]=bounds(f),cx=f.x+bw/2,cy=f.y+bh/2,r=f.angle*Math.PI/180;
        const c=Math.cos(r),s=Math.sin(r);
        const p=[[-f.w/2,-f.h/2],[f.w/2,-f.h/2],[f.w/2,f.h/2],[-f.w/2,f.h/2]]
            .map(([x,y])=>[cx+x*c-y*s,cy+x*s+y*c]);
        return sides.map((side,i)=>({side,a:p[i],b:p[(i+1)%4]}));
    }
    function cageJoined(f) {
        if(!f.cage) return new Set();
        const near=(a,b)=>Math.hypot(a[0]-b[0],a[1]-b[1])<.01;
        const others=Array.from(items.values()).filter(o=>o.cage&&o.id!==f.id&&o.placed&&!o.hidden&&[o.x,o.y,o.w,o.h,o.angle].every(Number.isFinite)&&o.w>0&&o.h>0).flatMap(cageEdges);
        return new Set(cageEdges(f).filter(e=>others.some(o=>near(e.a,o.b)&&near(e.b,o.a))).map(e=>e.side));
    }
    function renderFeature(f) {
        if(!f.placed||f.hidden||![f.x,f.y,f.w,f.h,f.angle].every(Number.isFinite)||f.w<=0||f.h<=0) return;
        const [bw,bh]=bounds(f), cx=f.x+bw/2,cy=f.y+bh/2,x=cx-f.w/2,y=cy-f.h/2;
        const selected=active===f.id;
        const g=el('g',{'data-feature-id':f.id,transform:'rotate('+f.angle+' '+cx+' '+cy+')',style:'cursor:move'});
        g.append(el('title',{},f.name+(f.measured||f.confirm?'':' — Needs measurements')));
        const joined=cageJoined(f);
        if(f.cage){
            const segments={top:[x,y,x+f.w,y],right:[x+f.w,y,x+f.w,y+f.h],bottom:[x+f.w,y+f.h,x,y+f.h],left:[x,y+f.h,x,y]};
            for(const [side,[x1,y1,x2,y2]] of Object.entries(segments)){
                if(joined.has(side))continue;
                g.append(el('line',{x1,y1,x2,y2,stroke:f.planned?'#16658d':'#a82863','stroke-width':selected?9:6,'stroke-dasharray':f.planned?'1 12':'none','stroke-linecap':f.planned?'round':'butt'}));
                g.append(el('line',{x1,y1,x2,y2,stroke:'transparent','stroke-width':14,'pointer-events':'stroke'}));
            }
        }else{
            g.append(el('rect',{x,y,width:f.w,height:f.h,rx:5,fill:selected?'#b7d5f5':'#eeeae0',stroke:selected?'#2271b1':'#777','stroke-width':selected?4:2.5,
                'stroke-dasharray':f.measured||f.confirm?'none':'8 5'}));
        }
        const r=f.angle*Math.PI/180,c=Math.abs(Math.cos(r)),s=Math.abs(Math.sin(r));
        const factor=Math.min(f.w/Math.max(.0001,c*bw+s*bh),f.h/Math.max(.0001,s*bw+c*bh));
        const labelW=bw*factor,labelH=bh*factor;
        const words=f.name.split(/\s+/);
        const lines=words.length>1 && f.name.length*12>labelW ? [words.slice(0,Math.ceil(words.length/2)).join(' '),words.slice(Math.ceil(words.length/2)).join(' ')] : [f.name];
        const fs=Math.max(1,Math.min(24,labelH/(lines.length*1.25),labelW/(Math.max(1,...lines.map(line=>line.length))*.58)));
        const label=el('text',{x:cx,y:cy,'text-anchor':'middle','dominant-baseline':'central','font-size':fs,fill:f.cage?(f.planned?'#16658d':'#861a50'):selected?'#174a7c':'#293429','pointer-events':f.cage?'auto':'none',transform:'rotate('+(-f.angle)+' '+cx+' '+cy+')'});
        lines.forEach((line,i)=>label.append(el('tspan',{x:cx,y:cy+(i-(lines.length-1)/2)*fs*1.1},line)));
        g.append(label);
        for(const o of f.openings) {
            if(!openingOK(o,f)||joined.has(o.edge)) continue;
            let x1,x2,y1,y2;
            if(o.edge==='top'||o.edge==='bottom'){x1=x+o.offset;x2=x1+o.width;y1=y2=y+(o.edge==='bottom'?f.h:0);}
            else{y1=y+o.offset;y2=y1+o.width;x1=x2=x+(o.edge==='right'?f.w:0);}
            const d='M'+x1+' '+y1+'L'+x2+' '+y2;
            g.append(el('path',{d,stroke:'#fff','stroke-width':13,'pointer-events':'none'}));
            g.append(el('path',{d,stroke:'#35678d','stroke-width':5,'stroke-dasharray':'10 6','pointer-events':'none'}));
            // End bars are perpendicular to the door edge; the group rotates as one.
            const bars=(o.edge==='top'||o.edge==='bottom')
                ? 'M'+x1+' '+(y1-8)+'V'+(y1+8)+' M'+x2+' '+(y2-8)+'V'+(y2+8)
                : 'M'+(x1-8)+' '+y1+'H'+(x1+8)+' M'+(x2-8)+' '+y2+'H'+(x2+8);
            g.append(el('path',{d:bars,fill:'none',stroke:'#263124','stroke-width':4,'pointer-events':'none'}));
            drawSwing(g,x1,y1,x2,y2,o);

        }
        // Only provisional footprints can be resized; blue corner handles are not measurements.
        if(selected && !f.measured) {
            const handleSize=Math.min(20,Math.max(8,Math.min(f.w,f.h)/3));
            for(const sx of [-1,1]) for(const sy of [-1,1]) {
                const hx=cx+sx*f.w/2,hy=cy+sy*f.h/2;
                const handle=el('rect',{x:hx-handleSize/2,y:hy-handleSize/2,width:handleSize,height:handleSize,
                    rx:2,fill:'#fff',stroke:'#2271b1','stroke-width':3,'data-resize-x':sx,'data-resize-y':sy,
                    style:'cursor:'+(sx===sy?'nwse-resize':'nesw-resize')});
                handle.append(el('title',{},'Drag to resize provisional footprint'));
                g.append(handle);
            }
        }
        layer.append(g);
    }
    function draw() {
        layer.replaceChildren();
        items.forEach(f=>{if(!f.cage&&f.id!==active) renderFeature(f);});
        if(items.has(active)&&!items.get(active).cage) renderFeature(items.get(active));
        items.forEach(f=>{if(f.cage&&f.id!==active) renderFeature(f);});
        if(items.has(active)&&items.get(active).cage) renderFeature(items.get(active));
        // Keep an outward swing visible without changing the coordinate system mid-drag.
        if(!drag){
            let margin=0;
            items.forEach(f=>{if(f.placed&&!f.hidden)for(const o of f.openings)if(['outward','both'].includes(o.swing)&&openingOK(o,f))margin=Math.max(margin,o.width+10);});
            const [x,y,w,h]=baseViewBox;
            const left=Math.max(-x,margin),top=Math.max(-y,margin),right=Math.max(x+w-1800,margin),bottom=Math.max(y+h-570,margin);
            svg.setAttribute('viewBox',[-left,-top,1800+left+right,570+top+bottom].join(' '));
        }
    }
    function options() {
        select.replaceChildren(new Option('Choose a feature',''));
        items.forEach(f=>{
            const suffix=f.hidden?' (Hidden by feature status)':!f.placed?' (Not on map)':!f.measured&&!f.confirm?' (Needs measurements)':'';
            select.add(new Option(f.name+suffix,f.id));
        });
        select.value=active===null?'':String(active);
    }
    function update() {
        let first='';
        for(const id of dirty) {const f=items.get(id),msg=issue(f);if(msg){first=f.name+': '+msg;break;}}
        warn.textContent=first;
        save.disabled=!dirty.size||!!first;
        reset.disabled=!dirty.size;
        $('plot31a-layout-status').textContent=dirty.size?' '+dirty.size+' feature(s) with unsaved changes.':' No unsaved changes.';
    }
    function fillPanel() {
        const f=items.get(active);
        add.hidden=!f||f.placed||f.hidden;
        panel.hidden=!f||!f.placed||f.hidden;
        if(panel.hidden) return;
        $('plot31a-feature-name').textContent=f.name;
        $('plot31a-measurement-status').textContent=f.measured?'Measured dimensions recorded.': 'Needs measurements — drag the blue corner handles to resize the provisional footprint. Recorded measurements stay unchanged unless you confirm the footprint.';
        $('plot31a-confirm-row').hidden=f.measured;
        confirm.checked=!!f.confirm;
        for(const [k,input] of Object.entries(fields)) input.value=Number.isFinite(f[k])?f[k]:'';
        fields.w.readOnly=fields.h.readOnly=f.measured;
        slider.value=f.angle;
        $('plot31a-edit-feature').href=f.editUrl||'#';
        fillOpeningRows(f);
    }
    function choose(id) {active=items.has(id)?id:null;options();fillPanel();draw();update();}
    function changed(f){dirty.add(f.id);options();draw();update();}
    select.addEventListener('change',()=>choose(Number(select.value)));
    add.addEventListener('click',()=>{
        const f=items.get(active);if(!f||f.hidden)return;
        f.placed=true;clamp(f);changed(f);fillPanel();
    });
    $('plot31a-remove-feature').addEventListener('click',()=>{
        const f=items.get(active);if(!f)return;
        f.placed=false;changed(f);fillPanel();
    });
    for(const [k,input] of Object.entries(fields)) input.addEventListener('input',()=>{
        const f=items.get(active);if(!f||input.readOnly)return;
        f[k]=input.value===''?NaN:Number(input.value);
        if((k==='w'||k==='h')&&!f.measured){f.confirm=false;confirm.checked=false;}
        if(k==='angle'&&whole(f.angle,0,359)){slider.value=f.angle;fillOpeningRows(f);}
        if((k==='w'||k==='h')&&whole(f.w,1,1800)&&whole(f.h,1,1800))fillOpeningRows(f);
        changed(f);
    });
    slider.addEventListener('input',()=>{const f=items.get(active);if(!f)return;f.angle=Number(slider.value);fields.angle.value=f.angle;fillOpeningRows(f);changed(f);});
    confirm.addEventListener('change',()=>{const f=items.get(active);if(!f)return;f.confirm=confirm.checked;changed(f);});
    function readOpenings(){
        const f=items.get(active);if(!f)return;
        rows.forEach(r=>{r.swingAngle.disabled=['both','none'].includes(r.swing.value);if(r.swing.value==='both')r.swingAngle.value='90';});
        f.openings=rows.filter(r=>r.edge.value).map(r=>toLocalOpening({edge:r.edge.value,offset:r.offset.value===''?NaN:Number(r.offset.value),width:r.width.value===''?NaN:Number(r.width.value),hinge:r.hinge.value,swing:r.swing.value,swing_angle:Number(r.swingAngle.value)},f));
        changed(f);
    }
    rows.forEach(r=>Object.values(r).forEach(input=>input.addEventListener('input',readOpenings)));
    function point(e){return new DOMPoint(e.clientX,e.clientY).matrixTransform(svg.getScreenCTM().inverse());}
    function resizeFromDrag(d, p) {
        const start=d.start, r=start.angle*Math.PI/180,c=Math.cos(r),s=Math.sin(r);
        const dx=p.x-d.p.x,dy=p.y-d.p.y;
        // Project pointer movement onto the feature's rotated local axes.
        const w=Math.max(1,Math.min(1800,Math.round(start.w+d.sx*(c*dx+s*dy))));
        const h=Math.max(1,Math.min(1800,Math.round(start.h+d.sy*(-s*dx+c*dy))));
        const [bw,bh]=bounds(start),cx=start.x+bw/2,cy=start.y+bh/2;
        function candidate(t){
            const nw=Math.round(start.w+(w-start.w)*t),nh=Math.round(start.h+(h-start.h)*t);
            const dw=d.sx*(nw-start.w)/2,dh=d.sy*(nh-start.h)/2;
            const next={...start,w:nw,h:nh};
            const [nbw,nbh]=bounds(next);
            // Hold the opposite corner still, including when the rectangle is rotated.
            next.x=Math.round(cx+c*dw-s*dh-nbw/2);
            next.y=Math.round(cy+s*dw+c*dh-nbh/2);
            return next;
        }
        function fits(f){const [mx,my]=limit(f);return whole(f.x,0,mx)&&whole(f.y,0,my);}
        let next=candidate(1);
        if(fits(next))return next;
        // Stop at the plot edge rather than unexpectedly moving the whole feature.
        let lo=0,hi=1,best=candidate(0);
        if(!fits(best))return null;
        for(let i=0;i<20;i++){
            const mid=(lo+hi)/2,trial=candidate(mid);
            if(fits(trial)){best=trial;lo=mid;}else hi=mid;
        }
        return best;
    }
    svg.addEventListener('pointerdown',e=>{
        if(e.button!==0)return;
        const target=e.target.closest('[data-feature-id]');
        if(!target)return;
        const id=Number(target.dataset.featureId), f=items.get(id);
        const sx=Number(e.target.dataset?.resizeX),sy=Number(e.target.dataset?.resizeY);
        const resize=!f.measured&&[-1,1].includes(sx)&&[-1,1].includes(sy);
        e.preventDefault();choose(id);
        drag={pointer:e.pointerId,id,p:point(e),x:f.x,y:f.y,resize,sx,sy,start:{...f}};
        svg.setPointerCapture(e.pointerId);
    });
    svg.addEventListener('pointermove',e=>{
        if(!drag||drag.pointer!==e.pointerId)return;
        const f=items.get(drag.id),p=point(e);
        if(drag.resize){
            const next=resizeFromDrag(drag,p);
            if(!next||['x','y','w','h'].every(k=>f[k]===next[k]))return;
            for(const k of ['x','y','w','h']){f[k]=next[k];fields[k].value=f[k];}
            // A resize is a visual estimate, not an assertion of physical measurements.
            f.confirm=false;confirm.checked=false;
            fillOpeningRows(f);
            changed(f);
            return;
        }
        const x=Math.round(drag.x+p.x-drag.p.x),y=Math.round(drag.y+p.y-drag.p.y);
        if(x===f.x&&y===f.y)return;
        f.x=x;f.y=y;clamp(f);fields.x.value=f.x;fields.y.value=f.y;changed(f);
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(event=>svg.addEventListener(event,e=>{if(drag&&drag.pointer===e.pointerId){drag=null;draw();}}));
    $('plot31a-show-grid').addEventListener('change',e=>{$('plot31a-scale-grid').style.display=e.target.checked?'':'none';});
    reset.addEventListener('click',()=>{if(!window.confirm('Discard all unsaved layout changes?'))return;items.clear();data.features.forEach(f=>{const original=originals.get(f.id);items.set(f.id,copy(original));});dirty.clear();choose(active);});
    const originals=new Map(data.features.map(f=>[f.id,copy(f)]));
    $('plot31a-layout-form').addEventListener('submit',e=>{
        update();if(save.disabled){e.preventDefault();return;}
        $('plot31a-layout-changes').value=JSON.stringify(Array.from(dirty,id=>{
            const f=items.get(id);return {id,removed:!f.placed,x:f.x,y:f.y,w:f.w,h:f.h,angle:f.angle,confirm:!!f.confirm,openings:f.openings};
        }));
        submitting=true;
    });
    $('plot31a-surfaces-form').addEventListener('submit',e=>{if(dirty.size){e.preventDefault();window.alert('Save or discard your layout changes before updating the paving and gates.');}});
    window.addEventListener('beforeunload',e=>{if(dirty.size&&!submitting){e.preventDefault();e.returnValue='';}});
    choose(Number(data.initial));
})();
