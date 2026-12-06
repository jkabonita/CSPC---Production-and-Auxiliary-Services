/* Map the visible guide through an object-fit:cover video to native camera pixels. */
(function (root) {
    'use strict';
    function rectangle(width, height, video, guide) {
        const scale = Math.max(video.width / width, video.height / height);
        const offsetX = (width - video.width / scale) / 2;
        const offsetY = (height - video.height / scale) / 2;
        const padding = 0.025 * Math.max(guide.width, guide.height) / scale;
        const x = Math.max(0, offsetX + (guide.left - video.left) / scale - padding);
        const y = Math.max(0, offsetY + (guide.top - video.top) / scale - padding);
        const right = Math.min(width, offsetX + (guide.left + guide.width - video.left) / scale + padding);
        const bottom = Math.min(height, offsetY + (guide.top + guide.height - video.top) / scale + padding);
        return { x, y, width: right - x, height: bottom - y };
    }
    function capture(video, guide) {
        if (!video?.videoWidth || !guide) { window.alert('Wait for the camera image before taking a photo.'); return null; }
        const crop = rectangle(video.videoWidth, video.videoHeight, video.getBoundingClientRect(), guide.getBoundingClientRect());
        if (crop.width <= 0 || crop.height <= 0) return null;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(crop.width); canvas.height = Math.round(crop.height);
        canvas.getContext('2d').drawImage(video, crop.x, crop.y, crop.width, crop.height, 0, 0, canvas.width, canvas.height);
        return canvas;
    }
    const api = { rectangle, capture };
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.DocumentCameraCrop = api;
})(typeof globalThis !== 'undefined' ? globalThis : this);
