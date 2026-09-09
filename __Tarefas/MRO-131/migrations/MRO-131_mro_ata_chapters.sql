-- =====================================================
-- MRO-131 - Tabela de dominio: mro_ata_chapters
--
-- Fonte: TIPOS DE CAMPOS rev. 02.xlsx / aba "(1) ATA"
-- Lista oficial dos capitulos ATA (padrao ATA iSpec 2200)
-- enviada pelo cliente para importacao/consulta no sistema.
--
-- Regra de negocio:
--   - Tabela de DOMINIO/LOOKUP (sem FK em mro_tasks.ata_chapter)
--   - ata_id: PK autoincremento (serial).
--   - ata_number: numero do capitulo (0, 1, 5, 20...). NAO e PK:
--     faz parte da composicao do nome exibido, no formato
--     "{ata_number} - {ata_name}" (ex.: "27 - FLIGHT CONTROLS"),
--     mesmo padrao das fases ("0.0 - Aircraft Induction").
--   - Alimenta o SELECT do campo ata_chapter no cadastro da
--     tarefa (mro_tasks) e validacao/autocomplete na importacao.
--     O campo mro_tasks.ata_chapter usa "00"/"05"/"20" (2 digitos)
--     - conversao feita na tela/import ao gravar/consultar.
--   - sort_order sequencial (10 em 10) respeitando a ordem da lista.
-- =====================================================

-- 1) Dropa a tabela se existir (recria do zero) e cria a estrutura
DROP TABLE IF EXISTS public.mro_ata_chapters;

CREATE TABLE public.mro_ata_chapters (
    ata_id       serial               NOT NULL,
    ata_number   integer              NOT NULL,
    ata_name     character varying(120) NOT NULL,
    sort_order   integer              NOT NULL DEFAULT 0,
    created_at   timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT mro_ata_chapters_pkey PRIMARY KEY (ata_id)
);

COMMENT ON TABLE public.mro_ata_chapters IS
    'Capitulos ATA (dominio) - fonte: TIPOS DE CAMPOS rev. 02.xlsx / aba (1) ATA';

-- 2) Carga inicial (71 itens, ordem da lista) - ata_id e autoincremento.
-- Tabela recem-criada (drop acima) - INSERT simples sem ON CONFLICT.
INSERT INTO public.mro_ata_chapters (ata_number, ata_name, sort_order) VALUES
(0,  'Aircraft General',                                         10),
(1,  'Reserved for Airline Use',                                 20),
(2,  'Reserved for Airline Use',                                 30),
(3,  'Reserved for Airline Use',                                 40),
(4,  'Reserved for Airline Use',                                 50),
(5,  'TIME LIMITS/MAINTENANCE CHECKS',                           60),
(6,  'DIMENSIONS AND AREAS',                                     70),
(7,  'LIFTING AND SHORING',                                      80),
(8,  'LEVELING AND WEIGHING',                                    90),
(9,  'TOWING AND TAXI',                                          100),
(10, 'PARKING, MOORING, STORAGE AND RETURN TO SERVICE',          110),
(11, 'PLACARDS AND MARKINGS',                                    120),
(12, 'SERVICING - ROUTINE MAINTENANCE',                          130),
(18, 'VIBRATION AND NOISE ANALYSIS (HELICOPTER ONLY)',           140),
(20, 'STANDARD PRACTICES - AIRFRAME',                            150),
(21, 'AIR CONDITIONING AND PRESSURIZATION',                      160),
(22, 'AUTO FLIGHT',                                              170),
(23, 'COMMUNICATIONS',                                           180),
(24, 'ELECTRICAL POWER',                                         190),
(25, 'EQUIPMENT/FURNISHINGS',                                    200),
(26, 'FIRE PROTECTION',                                          210),
(27, 'FLIGHT CONTROLS',                                          220),
(28, 'FUEL',                                                     230),
(29, 'HYDRAULIC POWER',                                          240),
(30, 'ICE AND RAIN PROTECTION',                                  250),
(31, 'INDICATING/RECORDING SYSTEM',                              260),
(32, 'LANDING GEAR',                                             270),
(33, 'LIGHTS',                                                   280),
(34, 'NAVIGATION',                                               290),
(35, 'OXYGEN',                                                   300),
(36, 'PNEUMATIC',                                                310),
(37, 'VACUUM',                                                   320),
(38, 'WATER/WASTE',                                              330),
(39, 'ELECTRICAL - ELECTRONIC PANELS AND MULTIPURPOSE',          340),
(40, 'MULTISYSTEM',                                              350),
(41, 'WATER BALLAST',                                            360),
(42, 'INTEGRATED MODULAR AVIONICS',                              370),
(44, 'CABIN SYSTEMS',                                            380),
(45, 'DIAGNOSTIC AND MAINTENANCE SYSTEM',                        390),
(46, 'INFORMATION SYSTEMS',                                      400),
(47, 'NITROGEN GENERATION SYSTEM',                               410),
(48, 'IN FLIGHT FUEL DISPENSING',                                420),
(49, 'AIRBORNE AUXILIARY POWER',                                 430),
(50, 'CARGO AND ACCESSORY COMPARTMENTS',                         440),
(51, 'STANDARD PRACTICES AND STRUCTURES - GENERAL',              450),
(52, 'DOORS',                                                    460),
(53, 'FUSELAGE',                                                 470),
(54, 'NACELLES/PYLONS',                                          480),
(55, 'STABILIZERS',                                              490),
(56, 'WINDOWS',                                                  500),
(57, 'WINGS',                                                    510),
(61, 'PROPELLERS',                                               520),
(70, 'STANDARD PRACTICES ENGINE',                                530),
(71, 'POWER PLANT',                                              540),
(72, 'ENGINE - RECIPROCATING',                                   550),
(73, 'ENGINE-FUEL AND CONTROL',                                  560),
(74, 'IGNITION',                                                 570),
(75, 'BLEED AIR',                                                580),
(76, 'ENGINE CONTROLS',                                          590),
(77, 'ENGINE INDICATING',                                        600),
(78, 'EXHAUST',                                                  610),
(79, 'OIL',                                                      620),
(80, 'STARTING',                                                 630),
(81, 'TURBINES (RECIPROCATING ENGINES)',                         640),
(82, 'ENGINE WATER INJECTION',                                   650),
(83, 'ACCESSORY GEARBOXES',                                      660),
(84, 'PROPULSION AUGMENTATION',                                  670),
(85, 'FUEL CELL SYSTEMS',                                        680),
(89, 'FLIGHT TEST INSTALLATION',                                 690),
(91, 'CHARTS',                                                   700),
(92, 'Electrical System Installation',                           710);

-- 3) Conferencia depois (opcional)
-- SELECT ata_id, ata_number, ata_name FROM mro_ata_chapters ORDER BY sort_order;
-- Nome composto p/ exibicao: CONCAT(ata_number, ' - ', ata_name)
