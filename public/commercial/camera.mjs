export class CameraError extends Error{constructor(code,message){super(message);this.code=code;}}
const blobFromCanvas=(canvas,type='image/png')=>new Promise((resolve,reject)=>canvas.toBlob(b=>b?resolve(b):reject(new CameraError('capture','Pengambilan foto belum berhasil.')),type));
export class BrowserCameraProvider{
 constructor({deviceId='',mirror=true,onDisconnect=()=>{}}={}){this.deviceId=deviceId||localStorage.getItem('ff_camera_preference')||'';this.mirror=mirror;this.onDisconnect=onDisconnect;this.kind='browser';this.element=document.createElement('video');this.element.autoplay=true;this.element.muted=true;this.element.playsInline=true;this.element.className=mirror?'camera mirror':'camera';this.ready=false;this.paid=false;}
 async list(){if(!navigator.mediaDevices)throw new CameraError('unsupported','Kamera membutuhkan koneksi lokal aman atau HTTPS.');return (await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput');}
 async start(){try{
  const devices=await this.list();if(this.deviceId&&!devices.some(d=>d.deviceId===this.deviceId))throw new CameraError('missing','Kamera pilihan operator tidak terhubung.');
  this.stream=await navigator.mediaDevices.getUserMedia({video:{...(this.deviceId?{deviceId:{exact:this.deviceId}}:{facingMode:'user'}),width:{ideal:4096},height:{ideal:2160}},audio:false});this.track=this.stream.getVideoTracks()[0];this.track.addEventListener('ended',()=>{this.ready=false;this.onDisconnect();});this.element.srcObject=this.stream;await this.element.play();this.ready=true;this.settings=this.track.getSettings();
  localStorage.setItem('ff_camera_preference',this.settings.deviceId);this._change=async()=>{const ds=await this.list();if(!ds.some(d=>d.deviceId===this.settings.deviceId)){this.ready=false;this.onDisconnect();}};navigator.mediaDevices.addEventListener('devicechange',this._change);return this;
 }catch(e){this.ready=false;if(e instanceof CameraError)throw e;throw new CameraError(e.name==='NotAllowedError'?'denied':e.name==='NotReadableError'?'busy':'disconnected',e.name==='NotAllowedError'?'Izin kamera diperlukan dari operator.':'Kamera belum dapat digunakan. Minta bantuan operator.');}}
 async capture(){if(!this.ready||this.element.readyState<2)throw new CameraError('disconnected','Kamera terputus. Sesi tetap tersimpan.');
  if('ImageCapture'in window){try{const image=new ImageCapture(this.track);const blob=await image.takePhoto();if(blob?.size)return blob;}catch{/* Webcam without still-photo support uses its actual video resolution. */}}
  const c=document.createElement('canvas');c.width=this.element.videoWidth;c.height=this.element.videoHeight;c.getContext('2d').drawImage(this.element,0,0);return blobFromCanvas(c);
 }
 async frame(){if(!this.ready)throw new CameraError('disconnected','Kamera terputus.');const c=document.createElement('canvas');c.width=480;c.height=320;cover(c.getContext('2d'),this.element,0,0,480,320,false);return c.toDataURL('image/jpeg',.82);}
 async stop(){this.ready=false;if(this.stream)this.stream.getTracks().forEach(t=>t.stop());this.element.srcObject=null;if(this._change)navigator.mediaDevices.removeEventListener('devicechange',this._change);}
}
export function cover(ctx,img,x,y,w,h,mirror=false){const iw=img.videoWidth||img.naturalWidth||img.width,ih=img.videoHeight||img.naturalHeight||img.height;if(!iw||!ih)return;const scale=Math.max(w/iw,h/ih),nw=iw*scale,nh=ih*scale;ctx.save();if(mirror){ctx.translate(x+w,y);ctx.scale(-1,1);ctx.drawImage(img,(w-nw)/2,(h-nh)/2,nw,nh);}else ctx.drawImage(img,x+(w-nw)/2,y+(h-nh)/2,nw,nh);ctx.restore();}
export async function imageFrom(source){const i=new Image();const url=source instanceof Blob?URL.createObjectURL(source):source;i.src=url;try{await i.decode();return i;}finally{if(source instanceof Blob)URL.revokeObjectURL(url);}}
export async function dataUrl(blob){return new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(blob);});}
