export class CameraError extends Error{constructor(code,message){super(message);this.name='CameraError';this.code=code;}}
function bounded(promise,ms,code,message){let timer;return Promise.race([promise,new Promise((_,reject)=>{timer=setTimeout(()=>reject(new CameraError(code,message)),ms);})]).finally(()=>clearTimeout(timer));}
const blobFromCanvas=canvas=>bounded(new Promise((resolve,reject)=>{try{canvas.toBlob(b=>b?.size?resolve(b):reject(new CameraError('capture','Foto belum berhasil diproses. Tekan Coba Lagi; foto sebelumnya tetap tersimpan.')),'image/png');}catch{reject(new CameraError('capture','Foto tidak dapat diambil dari kamera. Tekan Coba Lagi.'));}}),12000,'capture_timeout','Pemrosesan foto terlalu lama. Sesi dijeda; tekan Coba Lagi.');
export class BrowserCameraProvider{
 constructor({deviceId='',mirror=true,onDisconnect=()=>{}}={}){
  let saved='';try{saved=localStorage.getItem('ff_camera_preference')||'';}catch{}
  this.deviceId=deviceId||saved;this.mirror=mirror;this.onDisconnect=onDisconnect;this.kind='browser';this.ready=false;this.generation=0;this.waiters=new Set();this.frameWaitMs=6000;
  this.element=document.createElement('video');this.element.autoplay=true;this.element.muted=true;this.element.defaultMuted=true;this.element.playsInline=true;
  for(const name of ['autoplay','muted','playsinline','webkit-playsinline'])this.element.setAttribute(name,'');
  this.element.className=mirror?'camera mirror':'camera';
 }
 async list(){if(!navigator.mediaDevices?.getUserMedia)throw new CameraError('unsupported','Kamera memerlukan Safari/Chrome dengan HTTPS. Buka tautan ini langsung di browser.');return(await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput');}
 failure(e){if(e instanceof CameraError)return e;const messages={NotAllowedError:['denied','Izin kamera ditolak. Izinkan kamera untuk situs ini di Safari, lalu tekan Coba Lagi.'],NotReadableError:['busy','Kamera sedang dipakai aplikasi lain atau dihentikan iOS. Tutup aplikasi kamera lain, lalu tekan Coba Lagi.'],NotFoundError:['missing','Kamera tidak ditemukan pada perangkat ini.'],OverconstrainedError:['settings','Kamera pilihan sebelumnya tidak tersedia. Tekan Coba Lagi untuk memilih kamera perangkat.']};const [code,message]=messages[e?.name]||['disconnected','Kamera terhenti. Foto yang sudah diambil tetap tersimpan. Tekan Coba Lagi.'];return new CameraError(code,message);}
 async start(){if(this.starting)return this.starting;const task=this._start();this.starting=task;try{return await task;}finally{if(this.starting===task)this.starting=null;}}
 async _start(){
  if(!this.element.isConnected)throw new CameraError('preview_missing','Pratinjau kamera belum terpasang. Tekan Coba Lagi.');
  if(document.hidden)throw new CameraError('background','Kembali ke halaman foto, lalu tekan Coba Lagi untuk melanjutkan kamera.');
  if(!navigator.mediaDevices?.getUserMedia)throw new CameraError('unsupported','Browser ini belum menyediakan kamera. Buka tautan HTTPS di Safari atau Chrome.');
  this.ready=false;const generation=++this.generation;let acquired;
  try{
   const acquire=async useSaved=>{
    const promise=navigator.mediaDevices.getUserMedia({video:{...(useSaved&&this.deviceId?{deviceId:{exact:this.deviceId}}:{facingMode:'user'}),width:{ideal:4096},height:{ideal:2160}},audio:false});
    promise.then(stream=>{if(generation!==this.generation)stream.getTracks().forEach(t=>t.stop());},()=>{});
    return bounded(promise,20000,'permission_timeout','Kamera belum diizinkan atau tidak merespons. Sesi dijeda; periksa izin lalu tekan Coba Lagi.');
   };
   try{acquired=await acquire(true);}catch(e){if(this.deviceId&&['OverconstrainedError','NotFoundError'].includes(e.name)){this.deviceId='';acquired=await acquire(false);}else throw e;}
   if(generation!==this.generation){acquired.getTracks().forEach(t=>t.stop());throw new CameraError('cancelled','Inisialisasi kamera dihentikan. Tekan Coba Lagi.');}
   this.stream=acquired;this.track=acquired.getVideoTracks()[0];if(!this.track)throw new CameraError('missing','Stream tidak memiliki kamera video.');
   this._ended=()=>this.disconnect('disconnected','Kamera terputus. Sesi dijeda; tekan Coba Lagi.');
   this._muted=()=>{if(this.ready)this.disconnect('interrupted','Kamera dijeda oleh perangkat. Kembali ke Safari lalu tekan Coba Lagi.');};
   this.track.addEventListener('ended',this._ended);this.track.addEventListener('mute',this._muted);
   this.element.srcObject=acquired;this.track.enabled=true;await this.playAndFrame(generation);
   this.settings=this.track.getSettings();this.ready=true;try{if(this.settings.deviceId)localStorage.setItem('ff_camera_preference',this.settings.deviceId);}catch{}
   return this;
  }catch(e){if(generation===this.generation)await this.stop();else acquired?.getTracks().forEach(t=>t.stop());throw this.failure(e);}
 }
 disconnect(code,message){this.ready=false;this.onDisconnect(new CameraError(code,message));}
 async playAndFrame(generation=this.generation){
  if(document.hidden)throw new CameraError('background','Halaman foto tidak aktif. Kembali ke Safari lalu tekan Coba Lagi.');
  if(!this.element.isConnected)throw new CameraError('preview_missing','Pratinjau kamera tidak aktif. Tekan Coba Lagi.');
  this.element.muted=true;this.element.defaultMuted=true;this.element.playsInline=true;
  if(this.element.paused||this.element.readyState<2)await bounded(Promise.resolve(this.element.play()),8000,'play_timeout','Pratinjau video belum berjalan. Sesi dijeda; tekan Coba Lagi.');
  await this.nextFrame(generation);return this;
 }
 nextFrame(generation=this.generation){const video=this.element;return new Promise((resolve,reject)=>{
  let callback,timer,poll,done=false;const initialTime=video.currentTime;
  const finish=error=>{if(done)return;done=true;clearTimeout(timer);clearInterval(poll);if(callback!==undefined)video.cancelVideoFrameCallback?.(callback);this.waiters.delete(cancel);error?reject(error):resolve();};
  const cancel=()=>finish(new CameraError('cancelled','Kamera dihentikan. Tekan Coba Lagi untuk melanjutkan.'));
  const valid=()=>generation===this.generation&&this.stream?.active&&this.track?.readyState==='live'&&!this.track.muted&&!video.paused&&video.readyState>=2&&video.videoWidth>0&&video.videoHeight>0&&video.isConnected&&!document.hidden;
  const check=()=>{if(generation!==this.generation)return cancel();if(document.hidden)return finish(new CameraError('background','Kamera dijeda saat halaman tidak aktif. Tekan Coba Lagi.'));if(!this.stream?.active||this.track?.readyState!=='live')return finish(new CameraError('disconnected','Kamera terputus. Tekan Coba Lagi.'));if(!video.requestVideoFrameCallback&&valid()&&video.currentTime>initialTime)finish();};
  this.waiters.add(cancel);timer=setTimeout(()=>finish(new CameraError('no_frames','Kamera belum menghasilkan gambar video. Sesi dijeda; periksa izin kamera lalu tekan Coba Lagi.')),this.frameWaitMs);poll=setInterval(check,50);
  if(video.requestVideoFrameCallback){const frame=()=>{if(done)return;if(valid())finish();else callback=video.requestVideoFrameCallback(frame);};callback=video.requestVideoFrameCallback(frame);}check();
 });}
 async ensureLive(){if(!this.stream?.active||this.track?.readyState!=='live'){await this.stop();return this.start();}try{this.track.enabled=true;await this.playAndFrame();this.settings=this.track.getSettings();this.ready=true;return this;}catch(e){this.ready=false;throw this.failure(e);}}
 async capture(){await this.ensureLive();const video=this.element,c=document.createElement('canvas');c.width=video.videoWidth;c.height=video.videoHeight;if(!c.width||!c.height)throw new CameraError('no_frames','Belum ada gambar kamera untuk difoto. Tekan Coba Lagi.');try{c.getContext('2d').drawImage(video,0,0,c.width,c.height);return await blobFromCanvas(c);}finally{c.width=c.height=0;}}
 async frame(){if(!this.ready||document.hidden||this.track?.readyState!=='live'||this.element.readyState<2||!this.element.videoWidth||!this.element.videoHeight)throw new CameraError('no_frames','Frame animasi kamera belum tersedia. Sesi dijeda; tekan Coba Lagi.');const c=document.createElement('canvas');c.width=480;c.height=320;cover(c.getContext('2d'),this.element,0,0,480,320,false);return c.toDataURL('image/jpeg',.82);}
 async stop(){this.ready=false;this.generation++;for(const cancel of [...this.waiters])cancel();if(this.track){this.track.removeEventListener('ended',this._ended);this.track.removeEventListener('mute',this._muted);}this.stream?.getTracks().forEach(t=>t.stop());this.element.pause();this.element.srcObject=null;this.track=this.stream=null;}
}
export function cover(ctx,img,x,y,w,h,mirror=false){const iw=img.videoWidth||img.naturalWidth||img.width,ih=img.videoHeight||img.naturalHeight||img.height;if(!iw||!ih)return;const scale=Math.max(w/iw,h/ih),nw=iw*scale,nh=ih*scale;ctx.save();if(mirror){ctx.translate(x+w,y);ctx.scale(-1,1);ctx.drawImage(img,(w-nw)/2,(h-nh)/2,nw,nh);}else ctx.drawImage(img,x+(w-nw)/2,y+(h-nh)/2,nw,nh);ctx.restore();}
export async function imageFrom(source){const i=new Image(),url=source instanceof Blob?URL.createObjectURL(source):source;try{await bounded(new Promise((resolve,reject)=>{i.onload=()=>i.naturalWidth&&i.naturalHeight?resolve():reject(new CameraError('decode','Ukuran foto tidak valid. Coba Lagi.'));i.onerror=()=>reject(new CameraError('decode','Foto tidak dapat dibaca. Coba Lagi.'));i.src=url;if(i.complete&&i.naturalWidth)resolve();}),12000,'decode_timeout','Foto belum selesai dibaca. Sesi dijeda; tekan Coba Lagi.');return i;}finally{i.onload=i.onerror=null;if(source instanceof Blob)URL.revokeObjectURL(url);}}
export async function dataUrl(blob){return bounded(new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=()=>reject(new CameraError('capture','Foto belum dapat disimpan. Coba Lagi.'));r.readAsDataURL(blob);}),12000,'save_timeout','Penyimpanan foto terlalu lama. Sesi dijeda; tekan Coba Lagi.');}
