'use strict';

export class BodyBackground {
  constructor() {
    this.canvas = null;
    this.ctx = null;
    this.elements = [];
    this.animationId = null;
    this.isActive = true;
    this.devicePixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    
    // Цвета для темного фона
    this.colors = {
      primary: 'rgba(40, 40, 50, 0.25)',
      secondary: 'rgba(100, 100, 120, 0.3)',
      grid: 'rgba(180, 180, 190, 0.4)'
    };
    
    // Параметры сетки
    this.gridOffsetX = 0;
    this.gridOffsetY = 0;
    this.gridSize = 60;
    
    this.isMobile = window.innerWidth <= 768;
    
    // Для защиты от мобильного resize
    this.lastWidth = window.innerWidth;
    this.lastHeight = window.innerHeight;
    this.resizeIgnoreThreshold = 100;
    
    this.init();
  }
  
  init() {
    this.createCanvas();
    this.setupResize();
    this.initElements();
    this.startAnimation();
  }
  
  createCanvas() {
    this.canvas = document.createElement('canvas');
    this.canvas.style.position = 'fixed';
    this.canvas.style.top = '0';
    this.canvas.style.left = '0';
    this.canvas.style.width = '100%';
    this.canvas.style.height = '100%';
    this.canvas.style.pointerEvents = 'none';
    this.canvas.style.zIndex = '0';
    this.canvas.style.display = 'block';
    
    // Вставляем после body, но перед всем содержимым
    document.body.prepend(this.canvas);
    
    this.ctx = this.canvas.getContext('2d');
    this.resizeCanvas();
  }
  
  resizeCanvas() {
    const width = window.innerWidth;
    const height = window.innerHeight;
    
    this.canvas.width = width * this.devicePixelRatio;
    this.canvas.height = height * this.devicePixelRatio;
    this.canvas.style.width = width + 'px';
    this.canvas.style.height = height + 'px';
    
    this.ctx.scale(this.devicePixelRatio, this.devicePixelRatio);
    this.width = width;
    this.height = height;
    
    this.gridSize = Math.min(width, height) / (this.isMobile ? 12 : 18);
  }
  
  setupResize() {
    let resizeTimeout;
    window.addEventListener('resize', () => {
      // Защита от мобильного resize (адресная строка)
      const currentWidth = window.innerWidth;
      const currentHeight = window.innerHeight;
      
      const widthDiff = Math.abs(currentWidth - this.lastWidth);
      const heightDiff = Math.abs(currentHeight - this.lastHeight);
      
      if (widthDiff < this.resizeIgnoreThreshold && heightDiff < this.resizeIgnoreThreshold) {
        return;
      }
      
      this.lastWidth = currentWidth;
      this.lastHeight = currentHeight;
      
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(() => {
        this.resizeCanvas();
        this.initElements();
      }, 200);
    });
    
    if (this.isMobile) {
      window.addEventListener('orientationchange', () => {
        setTimeout(() => {
          this.lastWidth = window.innerWidth;
          this.lastHeight = window.innerHeight;
          this.resizeCanvas();
          this.initElements();
        }, 400);
      });
    }
  }
  
  initElements() {
    this.elements = [];

    // Увеличиваем количество фигур
    const maxElements = this.isMobile ? 20 : 40;

    const rectsData = [
      { w: 200, h: 400, angle: 45, color: 'primary' },
      { w: 300, h: 500, angle: -45, color: 'primary' },
      { w: 80, h: 350, angle: 45, color: 'secondary' },
      { w: 150, h: 150, angle: -45, color: 'primary' },
      { w: 60, h: 250, angle: 45, color: 'secondary' },
      { w: 180, h: 180, angle: -45, color: 'primary' },
      { w: 100, h: 400, angle: 45, color: 'primary' },
      { w: 70, h: 70, angle: -45, color: 'secondary' },
      { w: 250, h: 80, angle: 45, color: 'primary' },
      { w: 120, h: 120, angle: -45, color: 'secondary' },
      { w: 45, h: 200, angle: 45, color: 'primary' },
      { w: 160, h: 160, angle: -45, color: 'primary' },
      { w: 90, h: 300, angle: 45, color: 'secondary' },
      { w: 55, h: 55, angle: -45, color: 'primary' },
      { w: 220, h: 60, angle: 45, color: 'secondary' },
      { w: 130, h: 130, angle: -45, color: 'primary' },
      { w: 75, h: 280, angle: 45, color: 'primary' },
      { w: 40, h: 180, angle: -45, color: 'secondary' },
      { w: 280, h: 90, angle: 45, color: 'primary' },
      { w: 95, h: 95, angle: -45, color: 'secondary' },
      { w: 65, h: 220, angle: 45, color: 'primary' },
      { w: 140, h: 140, angle: -45, color: 'primary' },
      { w: 50, h: 50, angle: 45, color: 'secondary' },
      { w: 190, h: 70, angle: -45, color: 'primary' },
      { w: 110, h: 350, angle: 45, color: 'secondary' },
      // Дополнительно: крупные «доминанты»
      { w: 350, h: 550, angle: 45, color: 'primary' },
      { w: 420, h: 120, angle: -45, color: 'secondary' },
      { w: 300, h: 300, angle: -45, color: 'primary' },
      { w: 260, h: 480, angle: 45, color: 'secondary' },
      { w: 380, h: 150, angle: -45, color: 'primary' },
      { w: 320, h: 320, angle: 45, color: 'secondary' },
      { w: 150, h: 520, angle: -45, color: 'primary' },
      { w: 400, h: 200, angle: 45, color: 'primary' },
      { w: 240, h: 240, angle: 45, color: 'secondary' },
      { w: 180, h: 560, angle: -45, color: 'primary' }
    ];

    const elementsCount = Math.min(rectsData.length, maxElements);
    const scale = this.isMobile ? 0.9 : 1.4;

    // Крупные — первыми, чтобы они разошлись по разным частям экрана
    const items = rectsData
      .slice(0, elementsCount)
      .sort((a, b) => (b.w * b.h) - (a.w * a.h));

    // Виртуальная сетка ячеек: одна фигура — одна ячейка
    const cols = Math.max(1, Math.round(Math.sqrt((elementsCount * this.width) / this.height)));
    const rows = Math.ceil(elementsCount / cols);
    const cellW = this.width / cols;
    const cellH = this.height / rows;

    // Перемешиваем ячейки
    const cells = [];
    for (let r = 0; r < rows; r++) {
      for (let c = 0; c < cols; c++) cells.push({ c, r });
    }
    for (let i = cells.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [cells[i], cells[j]] = [cells[j], cells[i]];
    }

    items.forEach((data, idx) => {
      const sizeMultiplier = this.isMobile
        ? (0.7 + Math.random() * 0.5)
        : (0.8 + Math.random() * 0.8);
      const width = data.w * scale * sizeMultiplier;
      const height = data.h * scale * sizeMultiplier;

      const cell = cells[idx % cells.length];

      // Джиттер: крупные фигуры гуляют меньше, мелкие — сильнее,
      // чтобы маленькие заполняли зазоры между большими
      const bigFactor = Math.min(width, height) / (Math.max(cellW, cellH) || 1);
      const jitterX = (Math.random() - 0.5) * cellW * Math.max(0.2, 0.9 - bigFactor);
      const jitterY = (Math.random() - 0.5) * cellH * Math.max(0.2, 0.9 - bigFactor);

      // Центр ячейки + джиттер, без « padding-тиски » по центру
      let x = (cell.c + 0.5) * cellW + jitterX;
      let y = (cell.r + 0.5) * cellH + jitterY;

      const speed = this.isMobile
        ? (0.02 + Math.random() * 0.04)
        : (0.03 + Math.random() * 0.06);
      const angle = Math.random() * Math.PI * 2;

      this.elements.push({
        x, y, width, height,
        rotation: data.angle * Math.PI / 180 + (Math.random() - 0.5) * 0.1,
        color: this.colors[data.color],
        delay: idx * 0.3,
        dx: Math.cos(angle) * speed,
        dy: Math.sin(angle) * speed,
        speed,
        originX: x,
        originY: y,
        amplitude: 8 + Math.random() * 20,
        phase: Math.random() * Math.PI * 2
      });
    });
  }
  
  drawGrid(ctx, offsetX, offsetY) {
    const gridSize = this.gridSize;
    const width = this.width;
    const height = this.height;
    
    ctx.save();
    
    ctx.globalAlpha = 0.03;
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.1)';
    ctx.lineWidth = 0.5;
    
    const startX = -gridSize + (offsetX % gridSize);
    for (let x = startX; x < width + gridSize; x += gridSize) {
      ctx.beginPath();
      ctx.moveTo(x, 0);
      ctx.lineTo(x, height);
      ctx.stroke();
    }
    
    const startY = -gridSize + (offsetY % gridSize);
    for (let y = startY; y < height + gridSize; y += gridSize) {
      ctx.beginPath();
      ctx.moveTo(0, y);
      ctx.lineTo(width, y);
      ctx.stroke();
    }
    
    ctx.restore();
  }
  
  startAnimation() {
    if (this.animationId) {
      cancelAnimationFrame(this.animationId);
    }
    this.animate();
  }
  
  animate() {
    if (!this.isActive) return;

    const ctx = this.ctx;
    const time = Date.now();

    // Очищаем канвас (эффект плавного затухания)
    ctx.clearRect(0, 0, this.width, this.height);

    // Медленное движение сетки
    const avgSpeed = 0.05;
    this.gridOffsetX += Math.cos(135 * Math.PI / 180) * avgSpeed;
    this.gridOffsetY += Math.sin(135 * Math.PI / 180) * avgSpeed;

    this.drawGrid(ctx, this.gridOffsetX, this.gridOffsetY);

    this.elements.forEach((el) => {
      // Очень медленное движение
      el.x += el.dx;
      el.y += el.dy;

      // Плавное покачивание вокруг центра
      const wobbleX = Math.sin(time / 5000 + el.phase) * el.amplitude * 0.3;
      const wobbleY = Math.cos(time / 6000 + el.phase * 0.7) * el.amplitude * 0.3;

      const currentX = el.x + wobbleX;
      const currentY = el.y + wobbleY;

      // Отскок от границ: центр фигуры может дойти до края,
      // то есть до половины размера фигура уходит за экран
      const halfWidth = el.width / 2;
      const halfHeight = el.height / 2;

      if (currentX > this.width - halfWidth * 0.5) {
        el.x = this.width - halfWidth * 0.5;
        el.dx *= -1;
      } else if (currentX < halfWidth * 0.5) {
        el.x = halfWidth * 0.5;
        el.dx *= -1;
      }

      if (currentY > this.height - halfHeight * 0.5) {
        el.y = this.height - halfHeight * 0.5;
        el.dy *= -1;
      } else if (currentY < halfHeight * 0.5) {
        el.y = halfHeight * 0.5;
        el.dy *= -1;
      }

      // Очень медленное изменение прозрачности
      const opacityBase = 0.3;
      const opacityRange = 0.4;
      const opacity = opacityBase + opacityRange * (0.5 + 0.5 * Math.sin(time / 8000 + el.delay * 2));

      ctx.save();
      ctx.globalAlpha = opacity;
      ctx.translate(currentX, currentY);
      ctx.rotate(el.rotation);

      ctx.fillStyle = el.color;
      ctx.fillRect(-halfWidth, -halfHeight, el.width, el.height);

      // Тонкая рамка для стиля
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.02)';
      ctx.lineWidth = 0.5;
      ctx.strokeRect(-halfWidth, -halfHeight, el.width, el.height);

      ctx.restore();
    });

    this.animationId = requestAnimationFrame(() => this.animate());
  }
  
  destroy() {
    this.isActive = false;
    if (this.animationId) {
      cancelAnimationFrame(this.animationId);
      this.animationId = null;
    }
    if (this.canvas) {
      this.canvas.remove();
    }
  }
}