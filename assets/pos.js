'use strict';
const $ = id => document.getElementById(id);
const rupiah = value => 'Rp' + Number(value).toLocaleString('id-ID');
for (const form of document.querySelectorAll('form[data-confirm]')) {
    form.addEventListener('submit', event => { if (!window.confirm(form.dataset.confirm)) event.preventDefault(); });
}
$('print')?.addEventListener('click', () => window.print());
const receipt = $('receipt');
const storageKey = user => 'olshop.cart.' + user;
function stored(user) { try { return JSON.parse(sessionStorage.getItem(storageKey(user)) || 'null'); } catch { return null; } }
if (receipt) {
    const old = stored(receipt.dataset.user);
    if (old?.key === receipt.dataset.key) {
        try { sessionStorage.setItem(storageKey(receipt.dataset.user), JSON.stringify({held:old.held})); } catch {}
    }
}
const register = $('register');
if (register) {
    const form = $('checkout');
    const buttons = Array.from(document.querySelectorAll('.product'));
    const catalog = new Map(buttons.map(button => [button.dataset.id, {...button.dataset, price:Number(button.dataset.price),stock:Number(button.dataset.stock)}]));
    let cart = new Map();
    let busy = false;
    let pending = null;
    const user = register.dataset.user;
    const message = text => { $('cart-status').textContent = text; };
    function save(value) {
        try { sessionStorage.setItem(storageKey(user),JSON.stringify(value)); return true; }
        catch { message('Penyimpanan tab tidak tersedia. Periksa riwayat sebelum mengulang pembayaran.'); return false; }
    }
    function persist() {
        return save({key:form.elements.key.value,items:[...cart.values()],discount:$('discount').value,method:$('method').value,cash:$('cash').value,pending,held});
    }
    function currentItems() { return [...cart.values()].map(({id,qty,price})=>({id,qty,price})); }
    function amounts() {
        const subtotal = [...cart.values()].reduce((n,p)=>n+p.price*p.qty,0);
        const discount = Number($('discount').value);
        const total = subtotal - discount;
        const cash = $('method').value==='cash';
        const tendered = cash ? Number($('cash').value) : total;
        const valid = cart.size>0 && cart.size<=100 && subtotal<=1e12 && Number.isSafeInteger(discount) && discount>=0 && total>0 && Number.isSafeInteger(tendered) && tendered>=total && tendered<=1e12;
        return {subtotal,total,tendered,valid,cash};
    }
    function payment() {
        const {subtotal,total,tendered,valid,cash} = amounts();
        $('subtotal').textContent = rupiah(subtotal);
        $('total').textContent = rupiah(Math.max(0,total));
        $('discount').max = String(Math.max(0,subtotal-1));
        $('cash-label').hidden = !cash;
        $('cash').disabled = !cash || !!pending;
        const options=$('cash-options');
        options.hidden=!cash || !!pending;
        if (options.dataset.total!==String(total)) {
            options.dataset.total=String(total);
            options.replaceChildren();
            const choices=new Set([total,...[10000,50000,100000].map(step=>Math.ceil(total/step)*step)]);
            for (const value of choices) {
                if (value<1 || value>1e12) continue;
                const button=control(value===total?'Uang pas':rupiah(value),'Bayar '+rupiah(value),()=>{
                    $('cash').value=value;
                    payment(); persist();
                });
                button.className='secondary'; options.append(button);
            }
        }
        $('payment-caption').textContent = cash ? (tendered>=total?'Kembalian: '+rupiah(Math.max(0,tendered-total)):'Kurang: '+rupiah(total-tendered)) : 'Pastikan pembayaran diterima sebelum menyimpan.';
        $('pay').disabled=busy || (!pending && (!valid || $('pay').dataset.shift!=='1'));
        $('pay').firstChild.textContent = pending ? 'Ulangi permintaan yang sama ' : 'Simpan pembayaran ';
    }
    function control(label,description,callback,disabled=false) {
        const b=document.createElement('button'); b.type='button'; b.textContent=label; b.setAttribute('aria-label',description); b.disabled=disabled; b.addEventListener('click',callback); return b;
    }
    function render() {
        const box=$('cart-items'); box.replaceChildren();
        if (!cart.size && !pending) {
            $('discount').value='0';
            $('cash').value='';
            $('method').value='cash';
        }
        $('cart-empty').hidden=cart.size>0;
        $('item-count').textContent=[...cart.values()].reduce((n,p)=>n+p.qty,0)+' item';
        for (const p of cart.values()) {
            const row=document.createElement('div'); row.className='cart-line';
            const name=document.createElement('div'); const strong=document.createElement('strong'); strong.textContent=p.name; const small=document.createElement('small'); small.textContent=rupiah(p.price)+' / unit'; name.append(strong,small);
            const cost=document.createElement('b'); cost.textContent=rupiah(p.price*p.qty);
            const qty=document.createElement('div'); qty.className='qty';
            const count=document.createElement('span'); count.textContent=p.qty;
            qty.append(control('−','Kurangi '+p.name,()=>change(p.id,-1),!!pending),count,control('+','Tambah '+p.name,()=>change(p.id,1),!!pending));
            const remove=control('×','Hapus '+p.name,()=>{cart.delete(p.id); render();},!!pending); remove.className='remove';
            row.append(name,cost,qty,remove); box.append(row);
        }
        for (const id of ['discount','method','cash']) $(id).disabled=!!pending;
        $('held-count').textContent=held.length;
        $('hold-cart').hidden=!!pending || !cart.size;
        $('reset-cart').hidden=!pending && !cart.size;
        payment(); persist();
    }
    function change(id,delta) {
        if (busy || pending) return;
        const p=catalog.get(id); const old=cart.get(id); const qty=(old?.qty||0)+delta;
        if (qty<=0) { cart.delete(id); render(); return; }
        if (!p || qty>p.stock || qty>10000 || (!old && cart.size>=100)) { message('Stok atau kapasitas keranjang tidak mencukupi.'); return; }
        cart.set(id,{id,name:p.name,qty,price:p.price}); message(''); render();
    }
    const reset=$('reset-cart');
    reset.addEventListener('click',()=>{
        if (!window.confirm(pending?'Periksa riwayat transaksi terlebih dahulu. Jika transaksi sudah tersimpan, jangan buat transaksi baru untuk pembayaran yang sama. Buang keranjang ini?':'Kosongkan keranjang?')) return;
        if (save({held})) location.reload();
    });
    const old=stored(user);
    let held=Array.isArray(old?.held) ? old.held : [];
    $('show-held').hidden=false;
    $('show-held').addEventListener('click',()=>{
        const list=$('held-list');
        list.replaceChildren();
        if (!held.length) list.textContent='Belum ada pesanan tertunda.';
        for (const order of held) {
            const row=document.createElement('div');
            const title=document.createElement('strong');
            const detail=document.createElement('small');
            const actions=document.createElement('div');
            actions.className='actions';
            title.textContent=order.time+' · '+rupiah(order.total);
            detail.textContent=order.items.map(p=>p.qty+' × '+p.name).join(', ');
            const resume=control('Lanjutkan','Lanjutkan '+title.textContent,()=>{
                const next=held.filter(h=>h!==order);
                // Replace draft and queue atomically; reload so the catalog is current.
                if (save({key:order.key,items:order.items,discount:order.discount,held:next})) location.reload();
                else $('holds').close();
            },!!pending || busy || !!cart.size);
            resume.className='primary';
            const remove=control('Hapus','Hapus '+title.textContent,()=>{
                if (!window.confirm('Hapus pesanan tertunda ini?')) return;
                const previous=held;
                held=held.filter(h=>h!==order);
                if (!persist()) held=previous;
                $('held-count').textContent=held.length;
                $('holds').close();
            });
            remove.className='secondary';
            actions.append(resume,remove);row.append(title,detail,actions);list.append(row);
        }
        $('holds').showModal();
    });
    $('hold-cart').addEventListener('click',()=>{
        if (busy || pending || !cart.size || !$('discount').reportValidity()) return;
        const order={key:form.elements.key.value,items:[...cart.values()],discount:$('discount').value,total:amounts().total,time:new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'})};
        if (!save({held:[...held,order]})) return;
        location.reload();
    });
    if (old && /^[a-f0-9]{32}$/.test(old.key) && Array.isArray(old.items)) {
        form.elements.key.value=old.key;
        pending=old.pending || null;
        for (const p of old.items) {
            if (!p || typeof p.id!=='string' || !Number.isInteger(p.qty)||p.qty<1) continue;
            const fresh=catalog.get(p.id);
            if (!pending && (!fresh || fresh.price!==p.price || fresh.stock<p.qty)) message('Harga atau stok berubah. Pesanan disesuaikan dengan katalog terbaru. Periksa kembali sebelum membayar.');
            if (pending) cart.set(p.id,p);
            else if (fresh && fresh.stock>0) cart.set(p.id,{id:p.id,name:fresh.name,price:fresh.price,qty:Math.min(p.qty,fresh.stock)});
        }
        $('discount').value=cart.size ? old.discount??0 : 0;
        $('method').value=old.method||'cash';
        $('cash').value=old.cash??'';
        if (pending) message('Permintaan pembayaran sebelumnya belum dikonfirmasi di layar ini. Ulangi permintaan yang sama atau periksa riwayat sebelum mengosongkan keranjang.');
    }
    for (const button of buttons) button.addEventListener('click',()=>change(button.dataset.id,1));
    function filter() {
        const q=$('search').value.trim().toLocaleLowerCase('id'); const cat=$('category').value; let shown=0;
        for (const b of buttons) {
            const p=catalog.get(b.dataset.id); const match=(!cat||cat===p.category)&&[p.name,p.sku,p.barcode].some(v=>v.toLocaleLowerCase('id').includes(q));
            b.hidden=!match; if(match)shown++;
        }
        $('shown-count').textContent=shown; $('catalog-empty').hidden=!!shown;
    }
    $('search').addEventListener('input',filter); $('category').addEventListener('change',filter);
    $('search').addEventListener('keydown',event=>{
        if(event.key!=='Enter')return; event.preventDefault(); const q=$('search').value.trim().toLocaleLowerCase('id'); if(!q)return;
        const match=[...catalog.values()].find(p=>p.barcode.toLocaleLowerCase('id')===q||p.sku.toLocaleLowerCase('id')===q);
        if(match){change(match.id,1);$('search').value='';filter();}else message('Barcode atau SKU tidak ditemukan.');
    });
    document.addEventListener('keydown',event=>{
        if (document.querySelector('dialog[open]')) return;
        if (event.key==='F2') { event.preventDefault(); $('search').focus(); }
        if (event.key==='F8' && !$('open-payment').hidden) { event.preventDefault(); $('open-payment').click(); }
    });
    for(const id of ['discount','method','cash']) $(id).addEventListener('input',()=>{payment();persist();});
    form.addEventListener('submit',event=>{
        if(busy || (!pending && (!amounts().valid || $('pay').dataset.shift!=='1'))){event.preventDefault();return;}
        if (!pending) {
            if (!window.confirm('Simpan pembayaran '+rupiah(amounts().total)+'? Pastikan pembayaran sudah diterima.')) {event.preventDefault();return;}
            pending={cart:currentItems(),discount:$('discount').value,method:$('method').value,tendered:amounts().tendered};
        }
        // Keep exact payload and key for safe retry, including after a lost network response.
        for(const name of ['discount','method']){form.elements[name].disabled=false;form.elements[name].value=pending[name];}
        form.elements.cart.value=JSON.stringify(pending.cart); form.elements.tendered.value=pending.tendered;
        busy=true; persist(); payment();
    });
    window.addEventListener('pageshow',event=>{if(event.persisted) location.reload();});
    render();
}
