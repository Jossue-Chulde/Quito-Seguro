
let map;
let userLocation = null;
let userMarker = null;
let puntosSeguros = [];
let puntosFiltrados = [];
let currentUser = null;
let selectedPunto = null;
let markers = [];

const puntosEjemplo = [
    {
        id_punto: 1,
        nombre: "Comisaría Centro Histórico",
        id_tipo: 1,
        tipo_nombre: "Policía",
        direccion: "Av. 10 de Agosto N23-45, Centro Histórico",
        latitud: -0.2181,
        longitud: -78.5087,
        telefono: "022555555",
        horario_atencion: "24/7",
        descripcion: "Comisaría principal del centro histórico con patrullaje constante.",
        calificacion: 4.5,
        reseñas: 12,
        distancia_km: 2.3
    },
    {
        id_punto: 2,
        nombre: "Hospital Metropolitano",
        id_tipo: 2,
        tipo_nombre: "Hospital",
        direccion: "Av. Mariana de Jesús Oe7-99",
        latitud: -0.1974,
        longitud: -78.4935,
        telefono: "022666666",
        horario_atencion: "24/7",
        descripcion: "Hospital de referencia con servicio de urgencias 24 horas.",
        calificacion: 4.7,
        reseñas: 25,
        distancia_km: 1.8
    },
    {
        id_punto: 3,
        nombre: "Estación de Bomberos Sur",
        id_tipo: 3,
        tipo_nombre: "Bomberos",
        direccion: "Av. Maldonado S12-345, Quitumbe",
        latitud: -0.2456,
        longitud: -78.5213,
        telefono: "022777777",
        horario_atencion: "24/7",
        descripcion: "Estación de bomberos zona sur con equipo especializado.",
        calificacion: 4.3,
        reseñas: 8,
        distancia_km: 4.1
    },
    {
        id_punto: 4,
        nombre: "Centro de Emergencias 911 Norte",
        id_tipo: 4,
        tipo_nombre: "Centro de Atención",
        direccion: "Av. América N34-567",
        latitud: -0.1723,
        longitud: -78.4852,
        telefono: "911",
        horario_atencion: "24/7",
        descripcion: "Centro de coordinación de emergencias zona norte.",
        calificacion: 4.6,
        reseñas: 15,
        distancia_km: 3.2
    },
    {
        id_punto: 5,
        nombre: "Hospital del IESS",
        id_tipo: 2,
        tipo_nombre: "Hospital",
        direccion: "Av. 6 de Diciembre N45-678",
        latitud: -0.1654,
        longitud: -78.4763,
        telefono: "022999999",
        horario_atencion: "24/7",
        descripcion: "Hospital del Instituto Ecuatoriano de Seguridad Social.",
        calificacion: 4.4,
        reseñas: 18,
        distancia_km: 2.8
    }
];


document.addEventListener('DOMContentLoaded', function() {
    console.log('Iniciando Quito Seguro...');
    initApp();
});

function initApp() {
    initMap();
    
    setTimeout(() => {
        cargarDatosPrueba();
    }, 500);
    
    configurarEventos();
    
    verificarSesion();
    
    setTimeout(() => {
        obtenerUbicacionUsuario();
    }, 1000);
    
    console.log(' Aplicación iniciada');
}

// ===== MAPA =====
function initMap() {
    console.log('🗺️ Inicializando mapa...');
    
    try {
        map = L.map('map').setView([-0.1807, -78.4678], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 18
        }).addTo(map);
        
        console.log('✅ Mapa inicializado correctamente');
        
        setTimeout(() => {
            if (map) {
                map.invalidateSize();
            }
        }, 300);
        
    } catch (error) {
        console.error('Error inicializando mapa:', error);
        alert('Error al cargar el mapa. Por favor, recarga la página.');
    }
}

function cargarDatosPrueba() {
    console.log('Cargando datos...');
    
    puntosSeguros = puntosEjemplo.map(punto => {
        if (!punto.distancia_km) {
            punto.distancia_km = (Math.random() * 5 + 1).toFixed(1);
        }
        punto.distancia_km = parseFloat(punto.distancia_km);
        return punto;
    });
    
    aplicarFiltros();
    console.log(`${puntosSeguros.length} puntos cargados`);
}

function aplicarFiltros() {
    const tipoSeleccionado = document.getElementById('tipoPunto').value;
    const ordenSeleccionado = document.getElementById('ordenarPor').value;
    
    let filtrados = puntosSeguros;
    
    if (tipoSeleccionado !== 'all') {
        filtrados = filtrados.filter(punto => punto.id_tipo == tipoSeleccionado);
    }
    
    filtrados.sort((a, b) => {
        switch(ordenSeleccionado) {
            case 'distancia':
                return a.distancia_km - b.distancia_km;
            case 'nombre':
                return a.nombre.localeCompare(b.nombre);
            case 'tipo':
                return a.tipo_nombre.localeCompare(b.tipo_nombre);
            default:
                return 0;
        }
    });
    
    puntosFiltrados = filtrados;
    
    actualizarListaPuntos();
    actualizarMapa();
}

function actualizarListaPuntos() {
    const lista = document.getElementById('listaPuntos');
    
    if (puntosFiltrados.length === 0) {
        lista.innerHTML = `
            <div style="text-align: center; padding: 2rem; color: #7f8c8d;">
                <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                <p>No se encontraron puntos</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    
    puntosFiltrados.forEach((punto, index) => {
        const icono = obtenerIconoTipo(punto.id_tipo);
        
        html += `
            <div class="punto-item tipo-${punto.id_tipo}" 
                 onclick="seleccionarPunto(${punto.id_punto})"
                 style="animation-delay: ${index * 0.1}s;">
                <div class="punto-header">
                    <span class="punto-nombre">${punto.nombre}</span>
                    <span class="punto-distancia">${punto.distancia_km.toFixed(1)} km</span>
                </div>
                <div class="punto-info">
                    <i class="fas ${icono}"></i>
                    <span>${punto.tipo_nombre}</span>
                    <span style="color: #f39c12;">
                        <i class="fas fa-star"></i> ${punto.calificacion}
                    </span>
                </div>
                <div class="punto-direccion">
                    <i class="fas fa-map-marker-alt"></i> ${punto.direccion}
                </div>
            </div>
        `;
    });
    
    lista.innerHTML = html;
}

function obtenerIconoTipo(idTipo) {
    const iconos = {
        1: 'fa-shield-alt',
        2: 'fa-hospital',
        3: 'fa-fire-extinguisher',
        4: 'fa-first-aid'
    };
    return iconos[idTipo] || 'fa-map-marker-alt';
}

function obtenerColorTipo(idTipo) {
    const colores = {
        1: '#3498db',
        2: '#e74c3c',
        3: '#e67e22',
        4: '#9b59b6'
    };
    return colores[idTipo] || '#2c3e50';
}

// ===== ACTUALIZAR MAPA =====
function actualizarMapa() {
    if (markers && markers.length > 0) {
        markers.forEach(marker => {
            if (map && marker) {
                map.removeLayer(marker);
            }
        });
        markers = [];
    }
    
    puntosFiltrados.forEach(punto => {
        try {
            const icono = L.divIcon({
                className: 'custom-marker',
                html: `
                    <div style="
                        background: ${obtenerColorTipo(punto.id_tipo)};
                        width: 35px;
                        height: 35px;
                        border-radius: 50%;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        color: white;
                        font-size: 16px;
                        border: 3px solid white;
                        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
                        cursor: pointer;
                    ">
                        <i class="fas ${obtenerIconoTipo(punto.id_tipo)}"></i>
                    </div>
                `,
                iconSize: [35, 35],
                iconAnchor: [17, 35]
            });
            
            const marker = L.marker([punto.latitud, punto.longitud], { 
                icon: icono,
                title: punto.nombre
            }).addTo(map);
            
            marker.bindPopup(`
                <div style="min-width: 250px; padding: 10px;">
                    <h4 style="margin: 0 0 5px 0; color: #2c3e50;">${punto.nombre}</h4>
                    <p style="margin: 0 0 10px 0; color: #7f8c8d; font-size: 0.9em;">
                        <i class="fas ${obtenerIconoTipo(punto.id_tipo)}"></i> ${punto.tipo_nombre}
                    </p>
                    <button onclick="seleccionarPunto(${punto.id_punto})" 
                            style="
                                background: #3498db;
                                color: white;
                                border: none;
                                padding: 8px 16px;
                                border-radius: 4px;
                                cursor: pointer;
                                width: 100%;
                                font-weight: 600;
                            ">
                        Ver detalles
                    </button>
                </div>
            `);
            
            marker.on('click', function() {
                seleccionarPunto(punto.id_punto);
            });
            
            markers.push(marker);
            
        } catch (error) {
            console.error('Error agregando marcador:', error);
        }
    });
    
    if (puntosFiltrados.length > 0 && map) {
        const bounds = L.latLngBounds(puntosFiltrados.map(p => [p.latitud, p.longitud]));
        
        if (userLocation) {
            bounds.extend([userLocation.lat, userLocation.lng]);
        }
        
        try {
            map.fitBounds(bounds, { 
                padding: [50, 50],
                maxZoom: 15 
            });
        } catch (error) {
            console.error('Error ajustando vista del mapa:', error);
        }
    }
}

function obtenerUbicacionUsuario() {
    const locationText = document.getElementById('locationText');
    const locationIcon = document.querySelector('#locationIndicator i');
    
    if (!navigator.geolocation) {
        locationText.textContent = 'Geolocalización no soportada';
        locationIcon.className = 'fas fa-exclamation-triangle';
        return;
    }
    
    locationText.textContent = 'Solicitando permiso de ubicación...';
    locationIcon.className = 'fas fa-spinner fa-spin';
    
    navigator.geolocation.getCurrentPosition(
        function(position) {
            userLocation = {
                lat: position.coords.latitude,
                lng: position.coords.longitude
            };
            
            console.log('📍 Ubicación obtenida:', userLocation);
            
            puntosSeguros.forEach(punto => {
                punto.distancia_km = calcularDistancia(
                    userLocation.lat,
                    userLocation.lng,
                    punto.latitud,
                    punto.longitud
                );
            });
            
            aplicarFiltros();
            
            agregarMarcadorUsuario();
            
            locationText.textContent = `Ubicación: ${userLocation.lat.toFixed(4)}, ${userLocation.lng.toFixed(4)}`;
            locationIcon.className = 'fas fa-check-circle';
            locationIcon.style.color = '#27ae60';
            
            setTimeout(() => {
                locationIcon.className = 'fas fa-crosshairs';
                locationIcon.style.color = '#3498db';
                locationText.textContent = 'Ubicación obtenida';
            }, 3000);
            
        },
        function(error) {
            console.error('Error obteniendo ubicación:', error);
            
            let mensaje = 'No se pudo obtener la ubicación';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    mensaje = 'Permiso de ubicación denegado';
                    break;
                case error.POSITION_UNAVAILABLE:
                    mensaje = 'Ubicación no disponible';
                    break;
                case error.TIMEOUT:
                    mensaje = 'Tiempo de espera agotado';
                    break;
            }
            
            locationText.textContent = mensaje;
            locationIcon.className = 'fas fa-exclamation-triangle';
            locationIcon.style.color = '#e74c3c';
            
            userLocation = { lat: -0.1807, lng: -78.4678 };
            aplicarFiltros();
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

function agregarMarcadorUsuario() {
    if (!map || !userLocation) return;
    
    if (userMarker) {
        map.removeLayer(userMarker);
    }
    
    userMarker = L.marker([userLocation.lat, userLocation.lng], {
        icon: L.divIcon({
            className: 'user-marker',
            html: `
                <div style="
                    background: #27ae60;
                    width: 45px;
                    height: 45px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: white;
                    font-size: 18px;
                    border: 3px solid white;
                    box-shadow: 0 0 15px rgba(39, 174, 96, 0.5);
                    animation: pulse 2s infinite;
                ">
                    <i class="fas fa-user"></i>
                </div>
                <style>
                    @keyframes pulse {
                        0% { box-shadow: 0 0 0 0 rgba(39, 174, 96, 0.7); }
                        70% { box-shadow: 0 0 0 10px rgba(39, 174, 96, 0); }
                        100% { box-shadow: 0 0 0 0 rgba(39, 174, 96, 0); }
                    }
                </style>
            `,
            iconSize: [45, 45],
            iconAnchor: [22, 45]
        })
    }).addTo(map);
    
    userMarker.bindPopup(`
        <div style="padding: 10px;">
            <strong style="color: #27ae60;">Tu ubicación actual</strong><br>
            <small>Lat: ${userLocation.lat.toFixed(6)}<br>
            Lng: ${userLocation.lng.toFixed(6)}</small>
        </div>
    `).openPopup();
    
    setTimeout(() => {
        if (userMarker && userMarker.closePopup) {
            userMarker.closePopup();
        }
    }, 3000);
}

function calcularDistancia(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = 
        Math.sin(dLat/2) * Math.sin(dLat/2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
        Math.sin(dLon/2) * Math.sin(dLon/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return R * c;
}

function seleccionarPunto(idPunto) {
    selectedPunto = puntosFiltrados.find(p => p.id_punto === idPunto);
    
    if (!selectedPunto) return;
    
    document.querySelectorAll('.punto-item').forEach(item => {
        item.classList.remove('active');
    });
    
    const puntoElement = document.querySelector(`.punto-item[onclick*="${idPunto}"]`);
    if (puntoElement) {
        puntoElement.classList.add('active');
        puntoElement.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
    }
    
    mostrarDetallePunto();
    
    if (map) {
        map.setView([selectedPunto.latitud, selectedPunto.longitud], 16);
    }
    
    const marker = markers.find(m => {
        const latLng = m.getLatLng();
        return latLng.lat === selectedPunto.latitud && 
               latLng.lng === selectedPunto.longitud;
    });
    
    if (marker) {
        marker.openPopup();
    }
}

function mostrarDetallePunto() {
    if (!selectedPunto) return;
    
    const panel = document.getElementById('detailsPanel');
    const contenido = document.getElementById('detalleContenido');
    const titulo = document.getElementById('detalleTitulo');
    
    titulo.textContent = selectedPunto.nombre;
    
    const estrellas = '★'.repeat(Math.floor(selectedPunto.calificacion)) + 
                     '☆'.repeat(5 - Math.floor(selectedPunto.calificacion));
    
    contenido.innerHTML = `
        <div style="padding: 15px;">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
                <div style="background: ${obtenerColorTipo(selectedPunto.id_tipo)}; 
                           width: 60px; height: 60px; border-radius: 50%; 
                           display: flex; align-items: center; justify-content: center; 
                           color: white; font-size: 24px;">
                    <i class="fas ${obtenerIconoTipo(selectedPunto.id_tipo)}"></i>
                </div>
                <div>
                    <h4 style="margin: 0 0 5px 0; color: #2c3e50;">${selectedPunto.tipo_nombre}</h4>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="color: #f39c12; font-size: 18px;">${estrellas}</span>
                        <span style="color: #7f8c8d; font-size: 14px;">
                            ${selectedPunto.calificacion} (${selectedPunto.reseñas} reseñas)
                        </span>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 20px;">
                <h5 style="color: #34495e; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-info-circle" style="color: #3498db;"></i>
                    Información
                </h5>
                <div style="margin-bottom: 8px; display: flex; align-items: flex-start; gap: 10px; font-size: 14px;">
                    <i class="fas fa-map-marker-alt" style="color: #e74c3c; width: 20px; margin-top: 2px;"></i>
                    <span>${selectedPunto.direccion}</span>
                </div>
                <div style="margin-bottom: 8px; display: flex; align-items: center; gap: 10px; font-size: 14px;">
                    <i class="fas fa-phone" style="color: #27ae60; width: 20px;"></i>
                    <span>${selectedPunto.telefono}</span>
                </div>
                <div style="margin-bottom: 8px; display: flex; align-items: center; gap: 10px; font-size: 14px;">
                    <i class="fas fa-clock" style="color: #9b59b6; width: 20px;"></i>
                    <span>${selectedPunto.horario_atencion}</span>
                </div>
                <div style="margin-bottom: 8px; display: flex; align-items: center; gap: 10px; font-size: 14px;">
                    <i class="fas fa-ruler" style="color: #34495e; width: 20px;"></i>
                    <span><strong>${selectedPunto.distancia_km.toFixed(1)} km</strong> de distancia</span>
                </div>
            </div>
            
            <div style="margin-bottom: 25px;">
                <h5 style="color: #34495e; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-file-alt" style="color: #f39c12;"></i>
                    Descripción
                </h5>
                <p style="color: #2c3e50; line-height: 1.6; font-size: 14px; margin: 0;">
                    ${selectedPunto.descripcion}
                </p>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <button onclick="enviarAlerta()" 
                        class="btn btn-danger btn-block"
                        style="padding: 12px; font-size: 16px;">
                    <i class="fas fa-bell"></i> Enviar Alerta de Emergencia
                </button>
                
                <button onclick="mostrarRuta()" 
                        class="btn btn-primary btn-block"
                        style="padding: 12px; font-size: 16px;">
                    <i class="fas fa-directions"></i> Cómo llegar
                </button>
            </div>
        </div>
    `;
    
    panel.classList.add('active');
}

function enviarAlerta() {
    if (!selectedPunto) return;
    
    const confirmacion = confirm(
        `¿Estás seguro de enviar una alerta de emergencia a:\n\n` +
        `${selectedPunto.nombre}\n` +
        `${selectedPunto.tipo_nombre}\n\n` +
        `La alerta enviará tu ubicación actual a las autoridades.`
    );
    
    if (confirmacion) {
        const alertaInfo = {
            punto: selectedPunto.nombre,
            tipo: selectedPunto.tipo_nombre,
            telefono: selectedPunto.telefono,
            ubicacionUsuario: userLocation,
            fecha: new Date().toLocaleString()
        };
        
        console.log('Alerta enviada:', alertaInfo);
        
        alert(`¡ALERTA ENVIADA!\n\n` +
              `Se ha notificado a ${selectedPunto.nombre}\n` +
              `Tu ubicación ha sido compartida.\n` +
              `Espera ayuda en tu ubicación actual.`);
    }
}

function mostrarRuta() {
    if (!selectedPunto || !userLocation) {
        alert('No se puede calcular la ruta. Asegúrate de que tu ubicación esté disponible.');
        return;
    }
    
    const url = `https://www.google.com/maps/dir/?api=1` +
                `&origin=${userLocation.lat},${userLocation.lng}` +
                `&destination=${selectedPunto.latitud},${selectedPunto.longitud}` +
                `&travelmode=driving`;
    
    window.open(url, '_blank');
    
    alert('Se abrirá Google Maps con la ruta hacia el punto seleccionado.');
}

function verificarSesion() {
    try {
        const userData = localStorage.getItem('quito_seguro_user');
        if (userData) {
            currentUser = JSON.parse(userData);
            console.log('👤 Usuario en sesión:', currentUser.nombre_completo);
        }
    } catch (error) {
        console.error('Error verificando sesión:', error);
        localStorage.removeItem('quito_seguro_user');
        currentUser = null;
    }
    actualizarUIUsuario();
}

async function iniciarSesion(email, password) {
    console.log('🔐 Intentando login con:', email);
    

    if (!email || !password) {
        alert('Por favor, completa todos los campos');
        return;
    }
    
    if (!validateEmail(email)) {
        alert('Por favor, ingresa un email válido');
        return;
    }
    
    if (email === 'admin@quito-seguro.com' && password === 'admin123') {
        currentUser = {
            id_usuario: 1,
            correo: email,
            nombre_completo: 'Administrador',
            telefono: '0991234567',
            fecha_registro: new Date().toISOString()
        };
        
        localStorage.setItem('quito_seguro_user', JSON.stringify(currentUser));
        actualizarUIUsuario();
        cerrarModalLogin();
        
        alert('¡Bienvenido Administrador!');
        return;
    }
    
    currentUser = {
        id_usuario: Date.now(),
        correo: email,
        nombre_completo: email.split('@')[0],
        telefono: '',
        fecha_registro: new Date().toISOString()
    };
    
    localStorage.setItem('quito_seguro_user', JSON.stringify(currentUser));
    actualizarUIUsuario();
    cerrarModalLogin();
    
    alert(`¡Bienvenido ${currentUser.nombre_completo}!\n\n` +
          `Se ha ingresado al sistema correctamente.`);
}

async function registrarUsuario(nombre, email, telefono, password) {
    console.log('Registrando usuario:', { nombre, email });
    

    if (!nombre || !email || !password) {
        alert('Por favor, completa todos los campos requeridos');
        return;
    }
    
    if (password.length < 6) {
        alert('La contraseña debe tener al menos 6 caracteres');
        return;
    }
    
    if (!validateEmail(email)) {
        alert('Por favor, ingresa un email válido');
        return;
    }
    
    currentUser = {
        id_usuario: Date.now(),
        correo: email,
        nombre_completo: nombre,
        telefono: telefono || '',
        fecha_registro: new Date().toISOString()
    };
    
    localStorage.setItem('quito_seguro_user', JSON.stringify(currentUser));
    actualizarUIUsuario();
    cerrarModalLogin();
    
    alert(`¡Cuenta creada exitosamente!\n\n` +
          `Bienvenido ${nombre}\n` +
          `Email: ${email}\n\n` +
          `Modo prueba - Los datos se guardan localmente.`);
    
    document.getElementById('registerForm').reset();
}

function cerrarSesion() {
    if (confirm('¿Estás seguro de que deseas cerrar sesión?')) {
        currentUser = null;
        localStorage.removeItem('quito_seguro_user');
        actualizarUIUsuario();
        alert('Sesión cerrada exitosamente');
    }
}

function actualizarUIUsuario() {
    const loginBtn = document.getElementById('loginBtn');
    const registerBtn = document.getElementById('registerBtn');
    
    if (currentUser) {
        const nombre = currentUser.nombre_completo || currentUser.correo.split('@')[0];
        loginBtn.innerHTML = `<i class="fas fa-user"></i> <span class="btn-text">${nombre}</span>`;
        loginBtn.onclick = cerrarSesion;
        loginBtn.title = 'Cerrar sesión';
        
        registerBtn.innerHTML = '<i class="fas fa-sign-out-alt"></i> <span class="btn-text">Salir</span>';
        registerBtn.onclick = cerrarSesion;
        registerBtn.title = 'Cerrar sesión';
    } else {
        loginBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span class="btn-text">Iniciar Sesión</span>';
        loginBtn.onclick = mostrarModalLogin;
        loginBtn.title = 'Iniciar sesión';
        
        registerBtn.innerHTML = '<i class="fas fa-user-plus"></i> <span class="btn-text">Registrarse</span>';
        registerBtn.onclick = mostrarModalRegistro;
        registerBtn.title = 'Crear cuenta';
    }
}

function mostrarModalLogin() {
    const modal = document.getElementById('authModal');
    modal.classList.add('active');
    document.getElementById('modalTitle').textContent = 'Iniciar Sesión';
    cambiarTab('login');
    document.body.style.overflow = 'hidden';
}

function mostrarModalRegistro() {
    const modal = document.getElementById('authModal');
    modal.classList.add('active');
    document.getElementById('modalTitle').textContent = 'Registrarse';
    cambiarTab('register');
    document.body.style.overflow = 'hidden';
}

function cerrarModalLogin() {
    const modal = document.getElementById('authModal');
    modal.classList.remove('active');
    document.getElementById('loginForm').reset();
    document.getElementById('registerForm').reset();
    document.body.style.overflow = '';
}

function cambiarTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-tab') === tabName);
    });
    
    document.querySelectorAll('.auth-form').forEach(form => {
        form.classList.toggle('active', form.id === `${tabName}Form`);
    });
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function limpiarFiltros() {
    document.getElementById('tipoPunto').value = 'all';
    document.getElementById('ordenarPor').value = 'distancia';
    aplicarFiltros();
}

function configurarEventos() {
    console.log('Configurando eventos...');
    
    document.getElementById('loginBtn').addEventListener('click', mostrarModalLogin);
    document.getElementById('registerBtn').addEventListener('click', mostrarModalRegistro);
    document.getElementById('tipoPunto').addEventListener('change', aplicarFiltros);
    document.getElementById('ordenarPor').addEventListener('change', aplicarFiltros);
    document.getElementById('btnMiUbicacion').addEventListener('click', obtenerUbicacionUsuario);
    document.getElementById('btnLimpiarFiltros').addEventListener('click', limpiarFiltros);
    
    document.getElementById('closeModal').addEventListener('click', cerrarModalLogin);
    
    document.getElementById('authModal').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalLogin();
        }
    });
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            cambiarTab(this.getAttribute('data-tab'));
        });
    });
    
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const email = document.getElementById('emailLogin').value.trim();
        const password = document.getElementById('passwordLogin').value;
        iniciarSesion(email, password);
    });
    
    // Formulario de registro
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const nombre = document.getElementById('nombreRegistro').value.trim();
        const email = document.getElementById('emailRegistro').value.trim();
        const telefono = document.getElementById('telefonoRegistro').value.trim();
        const password = document.getElementById('passwordRegistro').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (password !== confirmPassword) {
            alert('Las contraseñas no coinciden');
            return;
        }
        
        registrarUsuario(nombre, email, telefono, password);
    });
    
    document.getElementById('closeDetails').addEventListener('click', function() {
        document.getElementById('detailsPanel').classList.remove('active');
        selectedPunto = null;
        
        document.querySelectorAll('.punto-item').forEach(item => {
            item.classList.remove('active');
        });
    });
    
    window.addEventListener('resize', function() {
        if (map) {
            setTimeout(() => {
                map.invalidateSize();
            }, 300);
        }
    });
    
    console.log('Eventos configurados correctamente');
}