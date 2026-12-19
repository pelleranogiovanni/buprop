# Matriz de trazabilidad

> Archivo generado por `php artisan trace:report` a partir de `docs/trazabilidad.yml`. No editar a mano.

Criterios: 58 hechos, 0 parciales, 0 faltan, 0 difieren del diseño.

| HU | Historia | Módulo | Prioridad | Hechos | Parciales | Faltan | Difieren | Verificados por test |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| HU-001 | Registro de usuario y validación de perfil | Cuentas y acceso | Alta | 6/6 | 0 | 0 | 0 | 6/6 |
| HU-002 | Inicio de sesión de usuario | Cuentas y acceso | Alta | 3/3 | 0 | 0 | 0 | 3/3 |
| HU-003 | Gestión de usuarios y roles (administrador) | Usuarios y roles | Alta | 4/4 | 0 | 0 | 0 | 4/4 |
| HU-004 | Publicación de propiedad con fotos, datos, requisitos y disponibilidad | Publicaciones | Alta | 9/9 | 0 | 0 | 0 | 9/9 |
| HU-005 | Validación de publicaciones (administrador) | Moderación | Alta | 4/4 | 0 | 0 | 0 | 4/4 |
| HU-006 | Carga y gestión de preferencias de búsqueda | Búsqueda | Media | 7/7 | 0 | 0 | 0 | 7/7 |
| HU-007 | Búsqueda de propiedades por filtros | Búsqueda | Alta | 8/8 | 0 | 0 | 0 | 8/8 |
| HU-008 | Búsqueda de propiedades en lenguaje natural | Búsqueda | Media | 4/4 | 0 | 0 | 0 | 4/4 |
| HU-009 | Visualización del detalle de la propiedad | Búsqueda | Alta | 3/3 | 0 | 0 | 0 | 3/3 |
| HU-010 | Comparación de propiedades seleccionadas | Comparación | Media | 4/4 | 0 | 0 | 0 | 1/4 |
| HU-011 | Contacto con propietario o inmobiliaria desde la plataforma | Contacto y visitas | Alta | 3/3 | 0 | 0 | 0 | 3/3 |
| HU-012 | Solicitud de visita a la propiedad | Contacto y visitas | Media | 3/3 | 0 | 0 | 0 | 3/3 |

## Inconsistencias

- HU-010.CA1 está marcado como done pero no tiene un test que pase.
- HU-010.CA2 está marcado como done pero no tiene un test que pase.
- HU-010.CA4 está marcado como done pero no tiene un test que pase.

## Detalle por historia

### HU-001 Registro de usuario y validación de perfil

Pencil: `ZDOCa`  
Código: `app/Http/Controllers/Auth/RegisterController.php`, `app/Http/Requests/RegisterUserRequest.php`, `app/Services/UserRegistrationService.php`, `app/Http/Responses/VerifyEmailResponse.php`, `resources/js/pages/auth/register.tsx`, `resources/js/pages/auth/verify-email.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-001.CA1 | Email ya registrado muestra error | Hecho | 1 ok |
| HU-001.CA2 | Contraseña inválida (mín. 8, mayúscula, minúscula, número, especial) avisa la restricción | Hecho | 4 ok |
| HU-001.CA3 | Al elegir rol pide los datos mínimos de ese tipo de usuario | Hecho | 2 ok |
| HU-001.CA4 | Inmobiliaria: nombre comercial, CUIT, matrícula, habilitación o documentación | Hecho | 2 ok |
| HU-001.CA5 | Formulario incompleto indica campos obligatorios | Hecho | 1 ok |
| HU-001.CA6 | Registro exitoso envía correo de validación para activar la cuenta | Hecho | 2 ok |

### HU-002 Inicio de sesión de usuario

Pencil: `N9vAE`, `q8eAqf`  
Código: `app/Providers/FortifyServiceProvider.php`, `app/Http/Responses/LoginResponse.php`, `resources/js/pages/auth/login.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-002.CA1 | Credenciales incorrectas muestran error | Hecho | 1 ok |
| HU-002.CA2 | Usuario validado accede a la home | Hecho | 2 ok |
| HU-002.CA3 | Usuario inactivo ve mensaje de bloqueo y pasos para reactivar | Hecho | 3 ok |

### HU-003 Gestión de usuarios y roles (administrador)

Pencil: `XAqpW`, `Jc0oe`  
Código: `app/Http/Controllers/Admin/UserManagementController.php`, `app/Services/Admin/UserManagementService.php`, `app/Services/Admin/UserPanelService.php`, `app/Support/AuditLog.php`, `app/Http/Middleware/EnsureUserIsActive.php`, `resources/js/pages/Admin/Users/Index.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-003.CA1 | El admin asigna o cambia el rol de un usuario | Hecho | 2 ok |
| HU-003.CA2 | Desactivar deja la cuenta inactiva y sin login | Hecho | 2 ok |
| HU-003.CA3 | Reactivar devuelve el acceso | Hecho | 1 ok |
| HU-003.CA4 | Cambio de rol o estado queda auditado (admin, fecha y hora, cambio) | Hecho | 1 ok |

### HU-004 Publicación de propiedad con fotos, datos, requisitos y disponibilidad

Pencil: `ZUW1v`, `x97iP`, `rO21C`, `FdKF1`, `WKXuv`  
Código: `app/Http/Controllers/PublishController.php`, `app/Http/Requests/StoreListingRequest.php`, `app/Http/Requests/UpdateListingRequest.php`, `app/Http/Requests/Concerns/ListingFormRules.php`, `app/Services/ListingPublicationService.php`, `app/Services/PublisherDashboardService.php`, `app/Policies/ListingPolicy.php`, `app/Support/ListingTerms.php`, `resources/js/pages/Listings/Form.tsx`, `resources/js/pages/Publisher/Dashboard.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-004.CA1 | Con todos los campos requeridos la publicación queda en revisión | Hecho | 1 ok |
| HU-004.CA2 | Campo obligatorio omitido muestra los faltantes | Hecho | 1 ok |
| HU-004.CA3 | Foto con formato o tamaño inválido se rechaza con mensaje | Hecho | 2 ok |
| HU-004.CA4 | Requisitos: documentación, garantías, recibos, depósito, adelanto u otros | Hecho | 1 ok |
| HU-004.CA5 | Condiciones: mascotas, niños o grupo familiar, forma de pago, servicios, uso permitido | Hecho | 1 ok |
| HU-004.CA6 | Disponibilidad: disponible, reservada o no disponible y fecha opcional | Hecho | 1 ok |
| HU-004.CA7 | Ubicación: dirección, barrio o zona y enlace de mapa opcional | Hecho | 1 ok |
| HU-004.CA8 | El publicador ve el estado y el motivo de rechazo en su panel | Hecho | 3 ok |
| HU-004.CA9 | Al aprobar pasa a publicada y es visible en el listado | Hecho | 2 ok |

### HU-005 Validación de publicaciones (administrador)

Pencil: `OxjqA`, `I2XC5`, `Odlcr`, `C9CV1`, `Gc9Ae`  
Código: `app/Http/Controllers/Admin/ListingModerationController.php`, `app/Services/Moderation/ListingModerationService.php`, `app/Services/Moderation/ModerationPanelService.php`, `app/Http/Requests/Admin/RejectListingRequest.php`, `app/Notifications/ListingApproved.php`, `app/Notifications/ListingRejected.php`, `resources/js/pages/Admin/Listings/Index.tsx`, `resources/js/pages/Admin/Listings/Show.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-005.CA1 | Panel de revisión con título, operación, usuario, fecha y estado | Hecho | 2 ok |
| HU-005.CA2 | Aprobar publica, hace visible y notifica al publicador | Hecho | 1 ok |
| HU-005.CA3 | Rechazar exige motivo, cambia a rechazada y notifica con el motivo | Hecho | 1 ok |
| HU-005.CA4 | Filtros por usuario, operación o fecha | Hecho | 1 ok |

### HU-006 Carga y gestión de preferencias de búsqueda

Pencil: `wNnul`, `gn5G3`, `oZiWG`  
Código: `app/Http/Controllers/Onboarding/PreferencesController.php`, `app/Http/Requests/Preferences/SavePreferencesRequest.php`, `app/Services/Search/SearchPreferenceService.php`, `app/Services/Search/PreferenceMatcher.php`, `app/Casts/PreferenceNotes.php`, `app/Services/TenantDashboardService.php`, `resources/js/pages/Onboarding/Preferences.tsx`, `resources/js/pages/Tenant/Dashboard.tsx`, `database/migrations/2026_12_18_100000_make_search_preference_operation_type_optional.php`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-006.CA1 | Registra operación, tipo, zona, precio, ambientes, dormitorios, baños, m², mascotas, grupo familiar, patio, garaje, comodidades y fecha | Hecho | 3 ok |
| HU-006.CA2 | Sin preferencias, búsqueda y comparador funcionan normalmente | Hecho | 1 ok |
| HU-006.CA3 | Con preferencias parciales sólo se consideran los datos informados | Hecho | 1 ok |
| HU-006.CA4 | La pantalla principal muestra propiedades recomendadas | Hecho | 3 ok |
| HU-006.CA5 | En búsquedas manuales las preferencias ordenan o destacan resultados | Hecho | 1 ok |
| HU-006.CA6 | Modificar preferencias actualiza el perfil de búsqueda | Hecho | 1 ok |
| HU-006.CA7 | La comparación muestra evaluación según preferencias | Hecho | 1 ok |

### HU-007 Búsqueda de propiedades por filtros

Pencil: `zHSqM`, `gyak6`  
Código: `app/Http/Controllers/PropertyController.php`, `app/Services/ListingService.php`, `app/Services/Search/SearchFilters.php`, `app/Models/Listing.php`, `app/Support/SearchCatalog.php`, `resources/js/pages/Properties/Index.tsx`, `resources/js/components/FilterPanel.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-007.CA1 | Filtra por tipo de operación | Hecho | 1 ok |
| HU-007.CA2 | Filtra por ubicación, barrio o zona | Hecho | 1 ok |
| HU-007.CA3 | Filtra por rango de precio | Hecho | 1 ok |
| HU-007.CA4 | Filtra por ambientes, dormitorios o baños | Hecho | 1 ok |
| HU-007.CA5 | Filtros avanzados: mascotas, grupo familiar, m², patio, garaje, comodidades, fecha disponible | Hecho | 1 ok |
| HU-007.CA6 | Prioriza filtros manuales y usa preferencias para ordenar o destacar | Hecho | 1 ok |
| HU-007.CA7 | Sólo muestra publicaciones visibles y disponibles | Hecho | 1 ok |
| HU-007.CA8 | Sin coincidencias muestra mensaje de sin resultados | Hecho | 1 ok |

### HU-008 Búsqueda de propiedades en lenguaje natural

Pencil: `zHSqM`, `gyak6`  
Código: `app/Services/Search/NaturalLanguageSearchService.php`, `app/Services/Search/RuleBasedQueryParser.php`, `app/Http/Controllers/PropertyController.php`, `resources/js/pages/Properties/Index.tsx`, `resources/js/pages/Home.tsx`, `resources/js/pages/Tenant/Dashboard.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-008.CA1 | Interpreta frases y muestra resultados acordes | Hecho | 2 ok |
| HU-008.CA2 | Considera ubicación, precio, tipo, ambientes, mascotas, garaje o patio | Hecho | 7 ok |
| HU-008.CA3 | Prioriza lo interpretado y complementa con preferencias | Hecho | 1 ok |
| HU-008.CA4 | Frase ambigua muestra mensaje con ejemplos de uso | Hecho | 1 ok |

### HU-009 Visualización del detalle de la propiedad

Pencil: `HAewn`  
Código: `app/Http/Controllers/PropertyController.php`, `app/Services/ListingPublicationService.php`, `resources/js/pages/PropertyDetail.tsx`, `resources/js/components/PropertyMap.tsx`, `resources/js/components/PropertyContactPanel.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-009.CA1 | Muestra fotos, datos, descripción, precio, ubicación, requisitos, condiciones y disponibilidad | Hecho | 1 ok |
| HU-009.CA2 | Con enlace de mapa cargado se accede a la ubicación | Hecho | 1 ok |
| HU-009.CA3 | Publicación no disponible muestra el aviso correspondiente | Hecho | 2 ok |

### HU-010 Comparación de propiedades seleccionadas

Pencil: `JMYob`, `eEvfw`  
Código: `app/Http/Controllers/ComparisonController.php`, `app/Services/PropertyComparisonService.php`, `app/Services/ComparisonAiService.php`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-010.CA1 | Hasta 3 propiedades en una misma vista | Hecho | — |
| HU-010.CA2 | Precio, ubicación, dimensiones, ambientes, dormitorios, baños, requisitos, condiciones y disponibilidad | Hecho | — |
| HU-010.CA3 | Con preferencias muestra evaluación de compatibilidad | Hecho | 1 ok |
| HU-010.CA4 | Más de 3 muestra mensaje de límite | Hecho | — |

### HU-011 Contacto con propietario o inmobiliaria desde la plataforma

Pencil: `LDmgQ`, `XBZTu`, `M6Jzc`, `xk1uR`, `Yswy8`  
Código: `app/Http/Controllers/ContactRequestController.php`, `app/Services/ContactRequestService.php`, `app/Services/RequestPresenter.php`, `app/Notifications/ContactRequestReceived.php`, `app/Http/Controllers/Publisher/ReceivedContactController.php`, `app/Http/Controllers/Tenant/SentRequestsController.php`, `resources/js/components/requests/ContactDetailModal.tsx`, `resources/js/pages/Publisher/Contacts.tsx`, `resources/js/pages/Tenant/Contacts.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-011.CA1 | Envía la consulta y se notifica por correo | Hecho | 2 ok |
| HU-011.CA2 | Guarda historial asociado a propiedad, interesado y publicador | Hecho | 2 ok |
| HU-011.CA3 | Propiedad no disponible informa el estado | Hecho | 1 ok |

### HU-012 Solicitud de visita a la propiedad

Pencil: `ssnYj`, `NDDzF`, `xoIUC`, `lrNzS`, `EaZXZ`  
Código: `app/Http/Controllers/VisitRequestController.php`, `app/Services/VisitRequestService.php`, `app/Models/VisitRequest.php`, `app/Casts/VisitComment.php`, `app/Notifications/VisitRequestReceived.php`, `app/Notifications/VisitRequestAnswered.php`, `app/Http/Controllers/Publisher/ReceivedVisitController.php`, `resources/js/components/requests/VisitDetailModal.tsx`, `resources/js/pages/Publisher/Visits.tsx`, `resources/js/pages/Tenant/Visits.tsx`

| Criterio | Descripción | Estado | Tests |
| --- | --- | --- | --- |
| HU-012.CA1 | Envía la solicitud al propietario o inmobiliaria | Hecho | 2 ok |
| HU-012.CA2 | Registra fecha o franja preferida y la envía | Hecho | 1 ok |
| HU-012.CA3 | No permite duplicar una visita pendiente para la misma propiedad e interesado | Hecho | 6 ok |

