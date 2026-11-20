export const palette={cream:'#FFF9EE',navy:'#26334A',yellow:'#F5C84D',coral:'#F29C91',mint:'#99C9AD',lavender:'#A8A3E3',sky:'#A9D3EB',pink:'#F4BDD9'};
export function applyBrand(brand){if(!brand)return;for(const [k,v]of Object.entries(brand.palette||{}))if(/^#[a-f0-9]{6}$/i.test(v))document.documentElement.style.setProperty('--'+k,v);document.documentElement.dataset.font=brand.font||'jakarta';document.querySelectorAll('[data-brand-logo]').forEach(i=>{i.src=brand.compact||brand.logo;i.alt=brand.name||'FlashFrame';});const icon=document.querySelector('link[rel=icon]');if(icon&&brand.favicon)icon.href=brand.favicon;}
export const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export const rupiah=n=>'Rp'+Number(n).toLocaleString('id-ID');
export const wib=d=>new Date(d).toLocaleString('id-ID',{timeZone:'Asia/Jakarta'})+' WIB';
