# setup-tailwind-vite.ps1
# Ejecutar en la raíz del proyecto Laravel

Write-Host "==> Verificando archivos base..." -ForegroundColor Cyan
if (!(Test-Path ".\package.json")) {
  Write-Error "No se encontró package.json. Asegúrate de estar en la raíz del proyecto."
  exit 1
}

# 1) Limpiar instalación anterior
Write-Host "==> Limpiando node_modules y cache npm..." -ForegroundColor Cyan
if (Test-Path ".\node_modules") { Remove-Item -Recurse -Force ".\node_modules" }
if (Test-Path ".\package-lock.json") { Remove-Item -Force ".\package-lock.json" }
npm cache clean --force | Out-Null

# 2) Instalar dependencias dev
Write-Host "==> Instalando dependencias (vite, laravel-vite-plugin, tailwindcss, postcss, autoprefixer)..." -ForegroundColor Cyan
npm install --save-dev vite laravel-vite-plugin tailwindcss postcss autoprefixer

# 3) Crear/Actualizar tailwind.config.js
$tConfig = @'
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
    "./resources/**/*.jsx",
    "./resources/**/*.ts",
    "./resources/**/*.tsx",
  ],
  theme: { extend: {} },
  plugins: [],
}
'@
Set-Content -Path ".\tailwind.config.js" -Value $tConfig -Encoding UTF8
Write-Host "   ✓ tailwind.config.js listo" -ForegroundColor Green

# 4) Crear/Actualizar postcss.config.js
$pConfig = @'
export default {
  plugins: {
    tailwindcss: {},
    autoprefixer: {},
  },
}
'@
Set-Content -Path ".\postcss.config.js" -Value $pConfig -Encoding UTF8
Write-Host "   ✓ postcss.config.js listo" -ForegroundColor Green

# 5) Crear recursos CSS/JS de entrada
if (!(Test-Path ".\resources")) { New-Item -ItemType Directory -Path ".\resources" | Out-Null }
if (!(Test-Path ".\resources\css")) { New-Item -ItemType Directory -Path ".\resources\css" | Out-Null }
if (!(Test-Path ".\resources\js"))  { New-Item -ItemType Directory -Path ".\resources\js"  | Out-Null }

$cssApp = "@tailwind base;`n@tailwind components;`n@tailwind utilities;`n"
Set-Content -Path ".\resources\css\app.css" -Value $cssApp -Encoding UTF8
Write-Host "   ✓ resources/css/app.css listo" -ForegroundColor Green

$jsApp = @'
// JS global de la app
console.log("App JS cargado");
'@
Set-Content -Path ".\resources\js\app.js" -Value $jsApp -Encoding UTF8
Write-Host "   ✓ resources/js/app.js listo" -ForegroundColor Green

# 6) Crear/Actualizar vite.config.js
$viteCfg = @'
import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js'],
      refresh: true,
    }),
  ],
})
'@
Set-Content -Path ".\vite.config.js" -Value $viteCfg -Encoding UTF8
Write-Host "   ✓ vite.config.js listo" -ForegroundColor Green

# 7) Asegurar scripts en package.json (dev/build)
Write-Host "==> Ajustando scripts en package.json..." -ForegroundColor Cyan
$pkg = Get-Content -Raw -Path ".\package.json" | ConvertFrom-Json
if (-not $pkg.scripts) { $pkg | Add-Member -MemberType NoteProperty -Name scripts -Value (@{}) }
$pkg.scripts.dev    = "vite"
$pkg.scripts.build  = "vite build"
$pkg.scripts.preview = "vite preview"
$pkg | ConvertTo-Json -Depth 10 | Set-Content -Path ".\package.json" -Encoding UTF8
Write-Host "   ✓ scripts dev/build configurados" -ForegroundColor Green

# 8) Mensaje final + recordatorio Blade
Write-Host "`n==> Todo listo." -ForegroundColor Green
Write-Host "Recuerda incluir en tu layout Blade (dentro de <head>):" -ForegroundColor Yellow
Write-Host "@vite(['resources/css/app.css','resources/js/app.js'])" -ForegroundColor Yellow
Write-Host "`nPara desarrollo:" -ForegroundColor Cyan
Write-Host "  1) php artisan serve" -ForegroundColor Cyan
Write-Host "  2) npm run dev" -ForegroundColor Cyan
Write-Host "`nPara build de producción:" -ForegroundColor Cyan
Write-Host "  npm run build   (genera public/build/*)" -ForegroundColor Cyan
