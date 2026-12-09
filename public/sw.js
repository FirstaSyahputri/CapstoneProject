/* US-13: service worker JobsKuy.
   - "Penerima siaran": menerima ketukan push dari server, bahkan saat tab/situs ditutup.
   - Menampilkan popup notifikasi dan membuka halaman terkait saat popup ditekan. */

   self.addEventListener('install', function () { self.skipWaiting(); });
   self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
   
   self.addEventListener('push', function (event) {
       event.waitUntil((async function () {
           // 1) Beri tahu halaman JobsKuy yang sedang terbuka agar badge bel langsung diperbarui.
           var wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
           wins.forEach(function (w) { w.postMessage({ type: 'notif-baru' }); });
   
           // 2) Ambil isi notifikasi terbaru dari server (ketukan push tidak membawa isi).
           var info = { title: 'JobsKuy', body: 'Ada kabar baru tentang lamaran Anda.', url: '/notifikasi', tag: 'jobskuy' };
           try {
               var res = await fetch('/push/terbaru', { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } });
               if (res.ok) info = await res.json();
           } catch (e) { /* pakai teks bawaan */ }
   
           // 3) Jika tab JobsKuy sedang tampil di layar, cukup badge-nya saja; tanpa popup ganda.
           var tampil = wins.some(function (w) { return w.visibilityState === 'visible'; });
           if (tampil) return;
   
           await self.registration.showNotification(info.title || 'JobsKuy', {
               body: info.body,
               tag: info.tag || 'jobskuy',
               data: { url: info.url || '/notifikasi' },
               icon: '/favicon.ico'
           });
       })());
   });
   
   self.addEventListener('notificationclick', function (event) {
       event.notification.close();
       var url = (event.notification.data && event.notification.data.url) || '/notifikasi';
   
       event.waitUntil((async function () {
           var wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
           for (var i = 0; i < wins.length; i++) {
               if ('focus' in wins[i]) { await wins[i].focus(); if ('navigate' in wins[i]) return wins[i].navigate(url); }
           }
           return self.clients.openWindow(url);
       })());
   });