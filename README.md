# 📊 Software Optimizador de Rutas y Decisiones

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![Responsive](https://img.shields.io/badge/Responsive-Yes-brightgreen.svg)](https://github.com/D3C0D1/Software-Optimizador-Rutas-Decisiones)

Sistema web para **Investigación de Operaciones** que resuelve problemas de **Transporte** y **Decisión bajo Incertidumbre** mediante métodos heurísticos y criterios de decisión clásicos. Incluye visualizaciones interactivas, comparaciones de algoritmos y recomendaciones basadas en análisis matemático.

![Dashboard Preview](https://via.placeholder.com/800x400/2563eb/ffffff?text=Dashboard+Preview)

---

## 🎯 Características Principales

### 🚚 Modelos de Transporte
Optimiza la distribución de productos desde múltiples orígenes hacia múltiples destinos minimizando costos totales:

- **Método de Esquina Noroeste**: Solución inicial básica mediante regla posicional
- **Método de Costo Mínimo**: Enfoque greedy priorizando celdas de menor costo
- **Método de Vogel (Aproximación)**: Heurística basada en penalidades para mejorar la solución inicial

#### Funcionalidades:
✅ Comparación automática de los 3 métodos  
✅ Visualización paso a paso de cada algoritmo  
✅ Gráficos interactivos con Chart.js  
✅ Recomendación de rutas óptimas con justificación matemática  
✅ Soporte para múltiples monedas (COP, USD, MXN, EUR)  
✅ Balanceo automático de oferta y demanda con variables ficticias  
✅ Ejemplos precargados con casos realistas  

### 🎲 Decisiones bajo Incertidumbre
Selecciona la mejor alternativa cuando no se conocen las probabilidades de los estados de la naturaleza:

- **Criterio Maximax**: Optimismo extremo (maximizar el mejor resultado posible)
- **Criterio Maximin**: Pesimismo extremo (maximizar el peor resultado posible)
- **Criterio Laplace**: Racionalidad con equiprobabilidad (promedio simple)
- **Criterio Hurwicz**: Balance entre optimismo y pesimismo con coeficiente α ajustable

#### Funcionalidades:
✅ Matriz de pagos flexible (hasta 8 alternativas × 8 estados)  
✅ Análisis comparativo de todos los criterios simultáneamente  
✅ Recomendaciones inteligentes sobre α según variabilidad de datos  
✅ Explicaciones detalladas del por qué de cada resultado  
✅ Gráficos de barras coloreados (verde=mejor, rojo=peor)  
✅ Identificación automática de empates con análisis de sensibilidad  

---

## 🖥️ Capturas de Pantalla

<details>
<summary>📱 Ver capturas del sistema</summary>

### Login Responsivo
![Login](https://via.placeholder.com/600x400/1e293b/ffffff?text=Login+Screen)

### Dashboard Principal
![Dashboard](https://via.placeholder.com/800x500/0f172a/ffffff?text=Dashboard+Principal)

### Modelo de Transporte
![Transporte](https://via.placeholder.com/800x500/0369a1/ffffff?text=Modelo+de+Transporte)

### Decisiones bajo Incertidumbre
![Decisiones](https://via.placeholder.com/800x500/7c3aed/ffffff?text=Decisiones)

### Gráficos Interactivos
![Gráficos](https://via.placeholder.com/800x500/16a34a/ffffff?text=Graficos+Comparativos)

</details>

---

## 🚀 Tecnologías Utilizadas

| Tecnología | Uso |
|-----------|-----|
| **PHP 7.4+** | Lógica de servidor y algoritmos de optimización |
| **SQLite** | Base de datos embebida para persistencia |
| **HTML5/CSS3** | Interfaz responsiva con CSS Grid y Flexbox |
| **JavaScript (Vanilla)** | Interactividad y manipulación del DOM |
| **Chart.js** | Visualización de gráficos de barras comparativos |
| **Feather Icons** | Iconografía moderna y minimalista |

---

## 📦 Instalación

### Requisitos Previos
- PHP 7.4 o superior
- Extensión SQLite habilitada en PHP
- Servidor web (Apache, Nginx, AMPPS, XAMPP, etc.)

### Pasos de Instalación

```bash
# 1. Clonar el repositorio
git clone https://github.com/D3C0D1/Software-Optimizador-Rutas-Decisiones.git
cd Software-Optimizador-Rutas-Decisiones

# 2. Importar la base de datos
sqlite3 optimizador.db < parcial_db.sql

# 3. Configurar permisos (Linux/Mac)
chmod -R 755 .
chmod 666 optimizador.db

# 4. Iniciar servidor de desarrollo
php -S localhost:8000
```

### Configuración en AMPPS/XAMPP
```bash
# Copiar proyecto a la carpeta del servidor
cp -r Software-Optimizador-Rutas-Decisiones /Applications/AMPPS/www/

# Acceder desde el navegador
http://localhost/Software-Optimizador-Rutas-Decisiones
```

---

## 🔐 Credenciales de Acceso

Por defecto, el sistema crea un usuario de prueba:

```
Usuario: admin
Contraseña: admin123
```

> ⚠️ **Importante**: Cambia las credenciales en producción editando `public/index.php`

---

## 📚 Uso del Sistema

### 1️⃣ Modelo de Transporte

#### Caso de Ejemplo: Distribución de Productos en Bogotá

Tienes 3 bodegas y debes abastecer 3 barrios:

| Desde/Hacia | Barrio 1 | Barrio 2 | Barrio 3 | Oferta |
|------------|----------|----------|----------|--------|
| **Bodega 1** | $25.000 | $3.500 | $4.200 | 15 |
| **Bodega 2** | $18.000 | $22.000 | $19.500 | 25 |
| **Bodega 3** | $2.800 | $5.000 | $24.000 | 20 |
| **Demanda** | 20 | 15 | 25 | **60 total** |

**Pasos:**
1. Accede a **Transporte → Ingresar formulario**
2. Ajusta dimensiones (3 orígenes × 3 destinos)
3. Ingresa costos, oferta y demanda
4. Haz clic en **"Resolver y Guardar"**
5. Compara resultados:
   - **Noroeste**: $1.372.500 (más caro por ruta escalera)
   - **Costo Mínimo**: $596.000 (óptimo, prioriza celdas baratas)
   - **Vogel**: $617.000 (balance entre velocidad y calidad)

#### Interpretación de Resultados
```
🏆 GANADOR: Costo Mínimo
Ahorro: $776.500 vs. Noroeste (56% de reducción)

Ruta Recomendada:
✓ Bodega 3 → Barrio 1: 20 unidades @ $2.800 = $56.000
✓ Bodega 1 → Barrio 2: 15 unidades @ $3.500 = $52.500
✓ Bodega 2 → Barrio 3: 25 unidades @ $19.500 = $487.500
```

### 2️⃣ Decisiones bajo Incertidumbre

#### Caso de Ejemplo: Selección de Proyecto de Inversión

3 proyectos con ingresos variables según escenario de mercado:

| Proyecto | Alto (COP) | Medio (COP) | Bajo (COP) |
|---------|-----------|------------|-----------|
| **A** | $1.200 M | $800 M | $350 M |
| **B** | $900 M | $700 M | $500 M |
| **C** | $1.000 M | $780 M | $150 M |

**Pasos:**
1. Ve a **Decisiones → Ingresar formulario**
2. Selecciona criterio (ej. Hurwicz con α=0.6)
3. Ingresa matriz de pagos (3 alternativas × 3 estados)
4. Haz clic en **"Calcular y Guardar"**
5. Analiza resultados:

```
📊 ANÁLISIS POR CRITERIO:

Maximax (Optimista): Proyecto A ($1.200 M) - Busca el mejor caso
Maximin (Conservador): Proyecto B ($500 M) - Asegura el peor caso
Laplace (Neutral): Proyecto A ($783 M promedio)
Hurwicz (α=0.6): Proyecto A ($860 M) - 60% optimismo, 40% cautela

🎯 RECOMENDACIÓN:
Si toleras riesgo → Proyecto A (mayor potencial)
Si priorizas estabilidad → Proyecto B (menor variabilidad)
```

---

## 🧮 Fundamentos Matemáticos

### Modelo de Transporte

#### Formulación del Problema
```
Minimizar: Z = Σᵢ Σⱼ cᵢⱼ · xᵢⱼ

Restricciones:
Σⱼ xᵢⱼ = Sᵢ  (oferta del origen i)
Σᵢ xᵢⱼ = Dⱼ  (demanda del destino j)
xᵢⱼ ≥ 0      (no negatividad)

Donde:
- cᵢⱼ: costo unitario de envío (i → j)
- xᵢⱼ: cantidad a transportar
- Sᵢ: oferta del origen i
- Dⱼ: demanda del destino j
```

#### Algoritmos Implementados

**1. Esquina Noroeste**
```php
Inicio: celda (1,1)
Mientras haya oferta y demanda:
    Asignar min(oferta_i, demanda_j)
    Si oferta_i = 0 → avanzar fila
    Si demanda_j = 0 → avanzar columna
```

**2. Costo Mínimo**
```php
Mientras haya oferta y demanda:
    Seleccionar celda (i,j) con menor cᵢⱼ disponible
    Asignar min(oferta_i, demanda_j)
    Descartar fila/columna agotada
```

**3. Vogel (Aproximación)**
```php
Mientras haya oferta y demanda:
    Para cada fila: penalidad = c₂ - c₁ (dos menores costos)
    Para cada columna: penalidad = c₂ - c₁
    Seleccionar fila/columna con mayor penalidad
    En esa fila/columna, asignar a celda de menor costo
```

### Decisiones bajo Incertidumbre

#### Criterios de Decisión

| Criterio | Fórmula | Perfil de Decisor |
|---------|---------|------------------|
| **Maximax** | max<sub>i</sub> { max<sub>j</sub> (p<sub>ij</sub>) } | Optimista extremo |
| **Maximin** | max<sub>i</sub> { min<sub>j</sub> (p<sub>ij</sub>) } | Conservador extremo |
| **Laplace** | max<sub>i</sub> { (1/m) · Σ<sub>j</sub> p<sub>ij</sub> } | Racionalista neutral |
| **Hurwicz** | max<sub>i</sub> { α · max<sub>j</sub>(p<sub>ij</sub>) + (1-α) · min<sub>j</sub>(p<sub>ij</sub>) } | Equilibrado (α ∈ [0,1]) |

**Guía para α en Hurwicz:**
- α → 1: Muy optimista (confianza en mejores escenarios)
- α = 0.7-0.8: Optimista moderado
- α = 0.5: Neutral (balance perfecto)
- α = 0.2-0.3: Cauteloso
- α → 0: Muy conservador (prioriza el peor caso)

---

## 📁 Estructura del Proyecto

```
Software-Optimizador-Rutas-Decisiones/
├── index.php                 # Punto de entrada (redirige a login)
├── parcial_db.sql           # Script de creación de BD SQLite
├── README.md                # Documentación principal
├── public/
│   ├── index.php            # Formulario de login
│   ├── dashboard.php        # Dashboard principal (núcleo del sistema)
│   ├── logout.php           # Cierre de sesión
│   └── assets/
│       └── style.css        # Estilos responsivos con CSS Grid
├── src/
│   ├── db.php               # Funciones de base de datos (CRUD)
│   ├── transport.php        # Algoritmos de transporte (NW, LC, Vogel)
│   ├── decision.php         # Criterios de decisión (Maximax, Maximin, etc.)
│   └── matrix.php           # Utilidades para manipulación de matrices
└── optimizador.db           # Base de datos SQLite (generada automáticamente)
```

### Arquitectura del Sistema

```
┌─────────────────────────────────────────┐
│          Usuario (Navegador)            │
└────────────────┬────────────────────────┘
                 │ HTTP Requests
┌────────────────▼────────────────────────┐
│          public/dashboard.php           │
│  (Controlador Principal + Vista)        │
├─────────────────────────────────────────┤
│  • Manejo de sesiones                   │
│  • Procesamiento de formularios         │
│  • Orquestación de lógica de negocio    │
│  • Renderizado HTML responsivo          │
└──────┬──────────────────┬───────────────┘
       │                  │
       ▼                  ▼
┌─────────────┐    ┌──────────────────┐
│   src/      │    │  public/assets/  │
│   *.php     │    │   style.css      │
├─────────────┤    └──────────────────┘
│ • db.php    │    (Diseño responsivo)
│ • transport │
│ • decision  │
└──────┬──────┘
       │
       ▼
┌──────────────────┐
│  optimizador.db  │
│  (SQLite)        │
├──────────────────┤
│ • users          │
│ • transport_ops  │
│ • decision_ops   │
└──────────────────┘
```

---

## 🎨 Diseño Responsivo

El sistema se adapta a cualquier dispositivo:

### Breakpoints
```css
/* Móvil: < 768px */
- Sidebar colapsable en menú hamburguesa
- Tablas con scroll horizontal
- Formularios en columna única

/* Tablet: 768px - 1024px */
- Sidebar semi-colapsado con iconos
- Gráficos escalados proporcionalmente

/* Desktop: > 1024px */
- Layout en 2 columnas (formulario + resultados)
- Sidebar completo con navegación expandida
```

### Componentes Adaptativos
- **Matrices**: Scroll horizontal en móvil, zoom en tablet/desktop
- **Gráficos**: Canvas responsivo con Chart.js
- **Modales**: Tamaño dinámico según viewport
- **Tablas**: `overflow-x: auto` para grandes datasets

---

## 🔧 Personalización

### Agregar Nuevos Métodos de Transporte

```php
// En src/transport.php

function metodo_personalizado(array $supply, array $demand, array $costs): array {
    $steps = [];
    [$S, $D, $C, $dummy] = transport_balance($supply, $demand, $costs);
    
    // Tu algoritmo aquí...
    
    return [
        'allocation' => $alloc,
        'total_cost' => transport_total_cost($alloc, $C),
        'steps' => $steps,
        'balanced_dummy' => $dummy
    ];
}
```

### Añadir Nuevo Criterio de Decisión

```php
// En src/decision.php

function decision_scores(array $payoffs, ?float $alpha): array {
    $scores = [/* criterios existentes */];
    
    // Ejemplo: Criterio Savage (Minimax Regret)
    $scores['savage'] = [];
    $max_per_state = array_map('max', array_map(null, ...$payoffs));
    foreach ($payoffs as $i => $row) {
        $regrets = [];
        foreach ($row as $j => $value) {
            $regrets[] = $max_per_state[$j] - $value;
        }
        $scores['savage'][$i] = max($regrets); // Minimizar máximo arrepentimiento
    }
    
    return $scores;
}
```

### Cambiar Tema Visual

```css
/* En public/assets/style.css */

:root {
    --primary-color: #2563eb;    /* Azul principal */
    --success-color: #22c55e;    /* Verde (mejor) */
    --danger-color: #ef4444;     /* Rojo (peor) */
    --warning-color: #f59e0b;    /* Naranja (intermedio) */
    --sidebar-width: 240px;      /* Ancho del menú lateral */
}
```

---

## 🧪 Testing

### Casos de Prueba Incluidos

El sistema incluye 7 ejemplos de transporte y 7 de decisiones:

**Transporte:**
- E1: Bogotá (3×3, COP) - Equilibrado
- E2: Costa Oeste (2×4, USD) - Oferta menor que demanda
- E3: CDMX (4×3, MXN) - Oferta mayor que demanda
- E4: Europa (3×2, EUR) - Costos decimales
- E6: Región Andina (3×3, COP) - Ajuste automático
- E7: Hub Nacional (4×3, USD) - Múltiples orígenes

**Decisiones:**
- D1-D7: Matrices de 2×3 a 5×3 con diferentes rangos de pagos
- DCOP: Caso realista con cifras en miles de millones (COP)

### Validación Manual

```bash
# Probar método de transporte con datos personalizados
php -r "
require 'src/transport.php';
\$supply = [100, 150, 120];
\$demand = [80, 90, 120, 80];
\$costs = [[10, 5, 8, 12], [7, 9, 6, 11], [8, 4, 10, 9]];
\$result = least_cost(\$supply, \$demand, \$costs);
print_r(\$result);
"
```

---

## 🤝 Contribuciones

¡Las contribuciones son bienvenidas! Sigue estos pasos:

1. **Fork** el repositorio
2. Crea una rama para tu feature (`git checkout -b feature/nueva-funcionalidad`)
3. Commit tus cambios (`git commit -am 'Añade nueva funcionalidad'`)
4. Push a la rama (`git push origin feature/nueva-funcionalidad`)
5. Abre un **Pull Request**

### Roadmap de Mejoras Futuras

- [ ] Exportar resultados a PDF/Excel
- [ ] Implementar método de transporte MODI (optimización post-solución inicial)
- [ ] Agregar criterio Savage (Minimax Regret)
- [ ] Soporte para múltiples usuarios con autenticación JWT
- [ ] Dashboard analítico con métricas históricas
- [ ] Integración con API REST para uso programático
- [ ] Tests unitarios con PHPUnit
- [ ] Documentación interactiva con ejemplos en vivo

---

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Consulta el archivo [LICENSE](LICENSE) para más detalles.

```
MIT License

Copyright (c) 2025 D3C0D1

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software...
```

---

## 👨‍💻 Autor

**D3C0D1**  
📧 Email: [tu-email@ejemplo.com](mailto:tu-email@ejemplo.com)  
🔗 GitHub: [@D3C0D1](https://github.com/D3C0D1)  
💼 LinkedIn: [Tu Perfil](https://linkedin.com/in/tu-perfil)

---

## 🙏 Agradecimientos

Este proyecto fue desarrollado como parte de la asignatura **Investigación de Operaciones**, aplicando conceptos de:
- Programación lineal
- Métodos heurísticos para problemas de transporte
- Teoría de decisiones bajo incertidumbre
- Diseño de interfaces web responsivas

### Referencias Académicas

- Taha, H. A. (2017). *Investigación de Operaciones* (10ª ed.). Pearson.
- Hillier, F. S., & Lieberman, G. J. (2015). *Introduction to Operations Research* (10th ed.). McGraw-Hill.
- Winston, W. L. (2004). *Operations Research: Applications and Algorithms* (4th ed.). Cengage Learning.

---

## 📊 Estadísticas del Proyecto

![GitHub repo size](https://img.shields.io/github/repo-size/D3C0D1/Software-Optimizador-Rutas-Decisiones)
![GitHub last commit](https://img.shields.io/github/last-commit/D3C0D1/Software-Optimizador-Rutas-Decisiones)
![GitHub stars](https://img.shields.io/github/stars/D3C0D1/Software-Optimizador-Rutas-Decisiones?style=social)

---

<div align="center">

**⭐ Si este proyecto te fue útil, considera darle una estrella en GitHub ⭐**

[🐛 Reportar Bug](https://github.com/D3C0D1/Software-Optimizador-Rutas-Decisiones/issues) • [✨ Solicitar Feature](https://github.com/D3C0D1/Software-Optimizador-Rutas-Decisiones/issues) • [📖 Documentación](https://github.com/D3C0D1/Software-Optimizador-Rutas-Decisiones/wiki)

</div>

---

## 🔍 Keywords

`investigacion-de-operaciones` `metodo-esquina-noroeste` `metodo-costo-minimo` `metodo-vogel` `criterio-maximax` `criterio-maximin` `criterio-laplace` `criterio-hurwicz` `optimizacion` `transporte` `decision-making` `php` `sqlite` `responsive-design` `chart-js` `operations-research` `linear-programming` `heuristic-methods`
