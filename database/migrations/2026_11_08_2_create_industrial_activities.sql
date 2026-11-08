-- Migration: Create the industrial_activities reference table
-- Centralised taxonomy of automotive industrial activities.
-- Each activity has a code, a family, multilingual labels (FR/EN/ES/AR),
-- an active flag and a display sort order.
-- The existing activity_type VARCHAR(100) column on questions/assessments
-- is preserved as-is; this table provides the canonical source that those
-- string values now reference.

CREATE TABLE industrial_activities (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(50)  NOT NULL UNIQUE,
  family      VARCHAR(100) NOT NULL,
  name_fr     VARCHAR(255) NOT NULL,
  name_en     VARCHAR(255) NOT NULL,
  name_es     VARCHAR(255) NOT NULL,
  name_ar     VARCHAR(255) NOT NULL,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order  INT          NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_industrial_activities_family ON industrial_activities(family);
CREATE INDEX idx_industrial_activities_active ON industrial_activities(is_active);

-- ----------------------------------------------------------------------
-- Seed: AQMI automotive industrial activity classification
-- ----------------------------------------------------------------------
INSERT INTO industrial_activities (code, family, name_fr, name_en, name_es, name_ar, is_active, sort_order) VALUES
-- Famille : Fabrication de pièces
('parts-stamping',       'Fabrication de pièces', 'Emboutissage / Découpage',                'Stamping / Cutting',                'Estampado / Corte',                'ختم / قص',                1, 10),
('parts-machining',      'Fabrication de pièces', 'Usinage',                                   'Machining',                         'Mecanizado',                        'تشغيل الآلات',            1, 11),
('parts-casting',        'Fabrication de pièces', 'Fonderie',                                  'Casting',                           'Fundición',                         'صب',                      1, 12),
('parts-forging',        'Fabrication de pièces', 'Forge',                                     'Forging',                           'Forja',                             'حدادة',                   1, 13),
('parts-plastic-inj',    'Fabrication de pièces', 'Injection plastique',                       'Plastic injection',                 'Inyección de plástico',             'حقن البلاستيك',           1, 14),
('parts-rubber',         'Fabrication de pièces', 'Pièces caoutchouc',                         'Rubber parts',                      'Piezas de caucho',                  'قطع المطاط',              1, 15),
('parts-composite',      'Fabrication de pièces', 'Pièces composites',                         'Composite parts',                   'Piezas compuestas',                 'قطع مركبة',               1, 16),

-- Famille : Assemblage et montage
('assembly-vehicle',     'Assemblage',            'Assemblage véhicule complet',               'Complete vehicle assembly',         'Ensamblaje de vehículo completo',   'تجميع المركبة الكامل',    1, 20),
('assembly-powertrain',  'Assemblage',            'Assemblage groupe motopropulseur',          'Powertrain assembly',               'Ensamblaje de tren motriz',         'تجميع مجموعة المحرك',     1, 21),
('assembly-module',      'Assemblage',            'Assemblage de modules / sous-ensembles',    'Module / sub-assembly',             'Ensamblaje de módulos',             'تجميع الوحدات',           1, 22),

-- Famille : Équipementiers (Tier 1 / Tier 2)
('oem-tier1-interior',   'Équipementier Tier 1',  'Équipementier - Habitacle / Intérieur',     'Tier 1 - Interior / Trim',          'Tier 1 - Interior',                 'مجهز من المستوى الأول - المقصورة', 1, 30),
('oem-tier1-exterior',   'Équipementier Tier 1',  'Équipementier - Carrosserie / Extérieur',   'Tier 1 - Body / Exterior',          'Tier 1 - Carrocería',               'مجهز من المستوى الأول - الهيكل',    1, 31),
('oem-tier1-chassis',    'Équipementier Tier 1',  'Équipementier - Châssis / Suspension',      'Tier 1 - Chassis / Suspension',     'Tier 1 - Chasis',                   'مجهز من المستوى الأول - الهيكل السفلي', 1, 32),
('oem-tier1-electronics','Équipementier Tier 1',  'Équipementier - Électronique / Électrique', 'Tier 1 - Electronics / Electrical', 'Tier 1 - Electrónica',              'مجهز من المستوى الأول - الإلكترونيات', 1, 33),
('oem-tier1-lighting',   'Équipementier Tier 1',  'Équipementier - Éclairage',                 'Tier 1 - Lighting',                 'Tier 1 - Iluminación',              'مجهز من المستوى الأول - الإضاءة', 1, 34),
('oem-tier2-generic',    'Équipementier Tier 2',  'Sous-traitant Tier 2 (générique)',          'Tier 2 supplier (generic)',         'Proveedor Tier 2 (genérico)',       'مورد من المستوى الثاني',  1, 40),

-- Famille : Fonderie et traitement de surface
('surface-treatment',    'Traitement de surface', 'Traitement de surface / Galvanisation',     'Surface treatment / Plating',       'Tratamiento superficial / Galvanizado', 'معالجة السطح / الطلاء',  1, 50),
('surface-painting',     'Traitement de surface', 'Peinture / Revêtement',                     'Painting / Coating',                'Pintura / Recubrimiento',           'طلاء / تغطية',            1, 51),
('surface-heat-treat',   'Traitement de surface', 'Traitement thermique',                      'Heat treatment',                    'Tratamiento térmico',               'معالجة حرارية',           1, 52),

-- Famille : Câblage et électronique
('wiring-harness',       'Câblage',               'Faisceaux électriques / Câblage',           'Wiring harnesses / Cabling',        'Mazos de cables / Cableado',        'أسلاك كهربائية',          1, 60),
('electronics-pcb',      'Électronique',          'Cartes électroniques / PCB',                'Electronic boards / PCB',           'Tarjetas electrónicas / PCB',       'لوحات إلكترونية',         1, 61),
('electronics-sensors',  'Électronique',          'Capteurs et actionneurs',                   'Sensors and actuators',             'Sensores y actuadores',             'أجهزة استشعار ومحركات',   1, 62),
('electronics-software', 'Électronique',          'Logiciel embarqué',                         'Embedded software',                 'Software embebido',                 'برمجيات مدمجة',           1, 63),

-- Famille : Plasturgie
('plastic-extrusion',    'Plasturgie',            'Extrusion plastique',                       'Plastic extrusion',                 'Extrusión de plástico',             'بثق البلاستيك',           1, 70),
('plastic-blowing',      'Plasturgie',            'Soufflage plastique',                       'Plastic blow molding',              'Soplado de plástico',               'نفخ البلاستيك',           1, 71),

-- Famille : Logistique et distribution
('logistics-packaging',  'Logistique',            'Conditionnement / Emballage',               'Packaging',                         'Embalaje',                          'تعبئة وتغليف',            1, 80),
('logistics-warehouse',  'Logistique',            'Stockage et entreposage',                   'Warehousing / Storage',             'Almacenamiento',                    'تخزين',                   1, 81),
('distribution-parts',   'Distribution',          'Distribution de pièces de rechange',        'Aftermarket parts distribution',    'Distribución de repuestos',         'توزيع قطع الغيار',        1, 82),

-- Famille : Prestation de services industriels
('services-engineering', 'Services industriels',  'Ingénierie / Bureau d\'études',             'Engineering / Design office',       'Ingeniería / Oficina técnica',      'هندسة / مكتب دراسات',    1, 90),
('services-quality',     'Services industriels',  'Prestation qualité / Inspection',           'Quality services / Inspection',     'Servicios de calidad / Inspección', 'خدمات الجودة / تفتيش',    1, 91),
('services-maintenance', 'Services industriels',  'Maintenance industrielle',                  'Industrial maintenance',            'Mantenimiento industrial',          'صيانة صناعية',            1, 92),
('services-consulting',  'Services industriels',  'Conseil et accompagnement',                 'Consulting',                        'Consultoría',                       'استشارات',                1, 93),

-- Famille : Import / Export
('import-distribution',  'Import / Export',       'Importation / Distribution',                'Import / Distribution',             'Importación / Distribución',        'استيراد / توزيع',         1, 100),
('export-trade',         'Import / Export',       'Exportation',                               'Export',                            'Exportación',                       'تصدير',                   1, 101);
