<?php
/**
 * ACF field groups, registered in PHP.
 *
 * Never exported to JSON, never created in the admin UI. This file is the only
 * source of truth for fields, so field changes arrive through git like any
 * other change and a staging database never diverges from production.
 *
 * Adding a section means three coordinated changes:
 *   1. a layout here
 *   2. templates/partials/sections/<name>.twig
 *   3. a block in assets/scss/_blocks.scss
 *
 * ACF is snake_case, the filesystem is kebab-case. `hero_main` → `hero-main.twig`.
 *
 * @package CoWeb
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build a field array without repeating the key prefix on every line.
 *
 * @param string              $key   Unique suffix; becomes field_coweb_{$key}.
 * @param string              $name  Field name as it appears in Twig.
 * @param string              $label Admin label.
 * @param string              $type  ACF field type.
 * @param array<string,mixed> $extra Any further ACF settings.
 * @return array<string,mixed>
 */
function coweb_field( string $key, string $name, string $label, string $type, array $extra = array() ): array {
	return array_merge(
		array(
			'key'   => 'field_coweb_' . $key,
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		),
		$extra
	);
}

/**
 * Eyebrow + heading + intro, the trio behind the `section-header` component.
 *
 * @param string $prefix Layout name, to keep field keys unique.
 * @return array<int,array<string,mixed>>
 */
function coweb_section_header_fields( string $prefix ): array {
	return array(
		coweb_field( $prefix . '_eyebrow', 'eyebrow', 'תווית עליונה', 'text' ),
		coweb_field(
			$prefix . '_heading',
			'heading',
			'כותרת',
			'text',
			array( 'required' => 1 )
		),
		coweb_field(
			$prefix . '_intro',
			'intro',
			'פסקת פתיחה',
			'textarea',
			array(
				'rows'         => 3,
				'new_lines'    => '',
				'instructions' => 'שתי שורות לכל היותר. אם צריך יותר — כנראה שזה סקשן תוכן ולא כותרת סקשן.',
			)
		),
	);
}

/**
 * Optional decorative photo under a section, rendered by
 * `partials/ui/section-background.twig`.
 *
 * Every section that has a background in Figma gets this one field, named
 * `background_image` everywhere, so the partial and the host modifier work the
 * same on every page. Empty means the section renders exactly as it would
 * without the field.
 *
 * An archive has no ACF row to carry one — the work index and the blog index
 * are queries, not pages — so those pass a `$name` and take the field from the
 * options page instead. The partial and the modifier stay the same either way.
 *
 * @param string $prefix Layout name, to keep field keys unique.
 * @param string $name   Field name in Twig. Defaults to the section name.
 * @param string $label  Admin label.
 * @return array<string,mixed>
 */
function coweb_background_image_field( string $prefix, string $name = 'background_image', string $label = 'תמונת רקע' ): array {
	return coweb_field(
		$prefix . '_background_image',
		$name,
		$label,
		'image',
		array(
			'return_format' => 'array',
			'preview_size'  => 'medium',
			'mime_types'    => 'jpg,jpeg,png,webp',
			'instructions'  => 'אופציונלי. תמונה דקורטיבית מתחת לתוכן — שכבת הכהיה נוספת אוטומטית, ואין צורך בטקסט חלופי. בלי תמונה הסקשן מוצג כרגיל.',
		)
	);
}

/**
 * The Flexible Content layouts. One entry per section partial.
 *
 * @return array<string,array<string,mixed>>
 */
function coweb_section_layouts(): array {
	return array(

		// ── hero_main ────────────────────────────────────────────────────────
		'layout_hero_main' => array(
			'key'        => 'layout_hero_main',
			'name'       => 'hero_main',
			'label'      => 'Hero ראשי',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_background_image_field( 'hero' ),
				// 2026-12-13: a picture of its own beside the copy, over the
				// background rather than baked into it. A content image, so it
				// carries alt text, unlike the background.
				coweb_field(
					'hero_side_image',
					'side_image',
					'תמונה לצד הכיתוב',
					'image',
					array(
						'return_format' => 'array',
						'preview_size'  => 'medium',
						'mime_types'    => 'jpg,jpeg,png,webp',
						'instructions'  => 'אופציונלי. מוצגת בעמודה משמאל לטקסט, מעל תמונת הרקע, והקצוות שלה נמסים לתוכה, לכן עדיף תמונה על רקע כהה. הטקסט החלופי שלה נקרא, אז כדאי למלא אותו בספריית המדיה.',
					)
				),
				coweb_field( 'hero_eyebrow', 'eyebrow', 'תווית עליונה', 'text' ),
				coweb_field(
					'hero_heading',
					'heading',
					'כותרת ראשית',
					'textarea',
					array(
						'rows'         => 2,
						'new_lines'    => '',
						'required'     => 1,
						'instructions' => 'זו ה־h1 של העמוד. סקשן אחד בלבד בעמוד אמור להכיל hero.',
					)
				),
				coweb_field(
					'hero_intro',
					'intro',
					'פסקת פתיחה',
					'textarea',
					array(
						'rows'      => 3,
						'new_lines' => '',
					)
				),
				coweb_field(
					'hero_actions',
					'actions',
					'כפתורים',
					'repeater',
					array(
						'max'          => 2,
						'layout'       => 'table',
						'button_label' => 'הוספת כפתור',
						'instructions' => 'שניים לכל היותר. הראשון הוא הפעולה המרכזית.',
						'sub_fields'   => array(
							coweb_field(
								'hero_action_link',
								'link',
								'קישור',
								'link',
								array( 'return_format' => 'array' )
							),
							coweb_field(
								'hero_action_variant',
								'variant',
								'סגנון',
								'select',
								array(
									'choices'       => array(
										'primary'   => 'ראשי',
										'secondary' => 'משני',
										'ghost'     => 'טקסט בלבד',
									),
									'default_value' => 'primary',
								)
							),
						),
					)
				),
			),
		),

		// ── logo_strip ───────────────────────────────────────────────────────
		'layout_logo_strip' => array(
			'key'        => 'layout_logo_strip',
			'name'       => 'logo_strip',
			'label'      => 'רצועת לקוחות',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'strip_label',
					'label',
					'תווית',
					'text',
					array( 'default_value' => 'עובד עם' )
				),
				coweb_field(
					'strip_clients',
					'clients',
					'לקוחות',
					'repeater',
					array(
						'layout'       => 'table',
						'button_label' => 'הוספת לקוח',
						'instructions' => 'שם הלקוח מוצג כטקסט עד שמעלים לוגו וקטורי.',
						'sub_fields'   => array(
							coweb_field(
								'strip_client_name',
								'name',
								'שם',
								'text',
								array( 'required' => 1 )
							),
							coweb_field(
								'strip_client_logo',
								'logo',
								'לוגו',
								'image',
								array(
									'return_format' => 'array',
									'preview_size'  => 'thumbnail',
									'mime_types'    => 'svg,png',
									'instructions'  => 'אופציונלי. SVG מועדף.',
								)
							),
						),
					)
				),
			),
		),

		// ── capabilities_grid ────────────────────────────────────────────────
		'layout_capabilities_grid' => array(
			'key'        => 'layout_capabilities_grid',
			'name'       => 'capabilities_grid',
			'label'      => 'רשת יכולות',
			'display'    => 'block',
			'sub_fields' => array_merge(
				array( coweb_background_image_field( 'cap' ) ),
				coweb_section_header_fields( 'cap' ),
				array(
					coweb_field(
						'cap_cards',
						'cards',
						'כרטיסים',
						'repeater',
						array(
							'layout'       => 'block',
							'button_label' => 'הוספת יכולת',
							'instructions' => 'המספור נוצר אוטומטית לפי הסדר — אין שדה מספר, וזה בכוונה.',
							'sub_fields'   => array(
								coweb_field(
									'cap_card_title',
									'title',
									'כותרת',
									'text',
									array( 'required' => 1 )
								),
								coweb_field(
									'cap_card_body',
									'body',
									'תיאור',
									'textarea',
									array(
										'rows'      => 3,
										'new_lines' => '',
									)
								),
							),
						)
					),
				)
			),
		),

		// ── process_steps ────────────────────────────────────────────────────
		'layout_process_steps' => array(
			'key'        => 'layout_process_steps',
			'name'       => 'process_steps',
			'label'      => 'שלבי תהליך',
			'display'    => 'block',
			'sub_fields' => array_merge(
				array( coweb_background_image_field( 'proc' ) ),
				coweb_section_header_fields( 'proc' ),
				array(
					coweb_field(
						'proc_style',
						'style',
						'תצוגה',
						'select',
						array(
							'choices'       => array(
								'row' => 'שורה (ברירת המחדל)',
								'timeline' => 'ציר אנכי, הכותרת בצד',
								'track' => 'מסלול עם נקודות',
							),
							'default_value' => 'row',
							'return_format' => 'value',
							'instructions'  => 'שורה מתאימה לשלושה עד חמישה שלבים קצרים. ציר אנכי מתאים לתיאורים ארוכים יותר. מסלול מדגיש שהשלבים באים זה אחרי זה.',
						)
					),
					coweb_field(
						'proc_steps',
						'steps',
						'שלבים',
						'repeater',
						array(
							'layout'       => 'block',
							'button_label' => 'הוספת שלב',
							'instructions' => 'המספור נוצר אוטומטית לפי הסדר.',
							'sub_fields'   => array(
								coweb_field(
									'proc_step_title',
									'title',
									'כותרת השלב',
									'text',
									array( 'required' => 1 )
								),
								coweb_field(
									'proc_step_body',
									'body',
									'תיאור',
									'textarea',
									array(
										'rows'      => 3,
										'new_lines' => '',
									)
								),
							),
						)
					),
				)
			),
		),

		// ── work_selected ────────────────────────────────────────────────────
		'layout_work_selected' => array(
			'key'        => 'layout_work_selected',
			'name'       => 'work_selected',
			'label'      => 'עבודות נבחרות',
			'display'    => 'block',
			'sub_fields' => array_merge(
				coweb_section_header_fields( 'work' ),
				array(
					coweb_field(
						'work_projects',
						'projects',
						'פרויקטים',
						'relationship',
						array(
							'post_type'     => array( 'work' ),
							'filters'       => array( 'search' ),
							'return_format' => 'object',
							'min'           => 1,
							'max'           => 6,
							'instructions'  => 'הסדר כאן הוא סדר התצוגה.',
						)
					),
					coweb_field(
						'work_link',
						'link',
						'קישור לכל העבודות',
						'link',
						array( 'return_format' => 'array' )
					),
				)
			),
		),

		// ── work_featured ────────────────────────────────────────────────────
		// The large cards on a work type's page (2026-12-13). Only the projects
		// are picked here: each card reads the project itself — its picture,
		// its tags, the first two headed blocks of its case study and its
		// stat row (coweb_work_summary()). Nothing is written twice, so a card
		// cannot drift from the case study it leads to.
		'layout_work_featured' => array(
			'key'        => 'layout_work_featured',
			'name'       => 'work_featured',
			'label'      => 'פרויקטים מובילים',
			'display'    => 'block',
			'sub_fields' => array_merge(
				coweb_section_header_fields( 'wf' ),
				array(
					coweb_field(
						'wf_style',
						'style',
						'תצוגה',
						'select',
						array(
							'choices'       => array(
								'rows' => 'שורות: טקסט ותמונה לסירוגין',
								'spotlight' => 'זרקור: פרויקט אחד בגדול',
								'columns' => 'עמודות: שלושה כרטיסים קצרים',
							),
							'default_value' => 'rows',
							'return_format' => 'value',
							'instructions'  => 'שורות מתאימות לשניים או שלושה פרויקטים. זרקור מתאים לפרויקט אחד. בעמודות הכרטיס קצר: התקציר והמספרים בלבד.',
						)
					),
					coweb_field(
						'wf_projects',
						'projects',
						'פרויקטים',
						'relationship',
						array(
							// Plugins too, since the plugins page took the same
							// skeleton: a plugin's card reads its own page.
							'post_type'     => array( 'work', 'plugin' ),
							'taxonomy'      => array(),
							'filters'       => array( 'search', 'taxonomy' ),
							'return_format' => 'object',
							'min'           => 1,
							'max'           => 3,
							'instructions'  => 'עד שלושה. הסדר כאן הוא סדר התצוגה. הטקסט והמספרים בכרטיס נלקחים מעמוד הפרויקט: שני הבלוקים הראשונים של "בלוקי טקסט" ו"שורת נתונים". פרויקט בלי אלה מוצג עם התקציר שלו. בתוסף מוצגים התקציר, כותרות הכרטיסים של "מה הוא עושה" ושורת הנתונים.',
						)
					),
				)
			),
		),

		// ── work_archive ─────────────────────────────────────────────────────
		// The project grid of the page being viewed — every project of the
		// work type, with its tag chips and paging. It has no projects field:
		// the list is the page's own query. A type's page without this row has
		// no grid, which is how מערכות and אפליקציות show their projects as
		// large cards only.
		'layout_work_archive' => array(
			'key'        => 'layout_work_archive',
			'name'       => 'work_archive',
			'label'      => 'כל הפרויקטים של הסוג',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'wa_eyebrow',
					'eyebrow',
					'תווית עליונה',
					'text',
					array(
						'instructions' => 'הרשת מציגה את כל הפרויקטים של סוג העבודה, עם תגיות הסינון. היא מוצגת רק בעמוד של סוג עבודה, לא בעמוד רגיל.',
					)
				),
				coweb_field( 'wa_heading', 'heading', 'כותרת', 'text' ),
				coweb_field(
					'wa_intro',
					'intro',
					'פסקת פתיחה',
					'textarea',
					array(
						'rows'      => 2,
						'new_lines' => '',
					)
				),
			),
		),

		// ── child_pages ──────────────────────────────────────────────────────
		// The cards are not picked here: they are the page's own published
		// children, in their Page Attributes order. A new child page shows up
		// on the parent without anyone remembering to add it — that is the
		// point of making it a parent. Each card is the child's featured image,
		// title and excerpt, through the same `project-card` the work grid uses.
		'layout_child_pages' => array(
			'key'        => 'layout_child_pages',
			'name'       => 'child_pages',
			'label'      => 'עמודי בן',
			'display'    => 'block',
			'sub_fields' => array_merge(
				array(
					coweb_field(
						'child_pages_note',
						'',
						'',
						'message',
						array( 'message' => 'מציג כרטיס לכל עמוד בן שפורסם תחת העמוד הזה, או לכל תוסף (לפי הבחירה למטה), לפי "סדר" בתכונות העמוד. התמונה והתקציר באים מהתמונה הראשית ומהתקציר של כל אחד.' )
					),
					// Task #219: the plugins moved from child pages to the
					// `plugin` type; the plugins page lists them from here.
					coweb_field(
						'child_pages_source',
						'source',
						'מה להציג',
						'select',
						array(
							'choices'       => array(
								'children' => 'עמודי הבן של העמוד',
								'plugin'   => 'התוספים (התוספים שלי)',
							),
							'default_value' => 'children',
							'ui'            => 0,
						)
					),
				),
				coweb_section_header_fields( 'child_pages' )
			),
		),

		// ── cta_band ─────────────────────────────────────────────────────────
		'layout_cta_band' => array(
			'key'        => 'layout_cta_band',
			'name'       => 'cta_band',
			'label'      => 'רצועת קריאה לפעולה',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'cta_heading',
					'heading',
					'כותרת',
					'text',
					array( 'required' => 1 )
				),
				coweb_field(
					'cta_sub',
					'sub',
					'שורת משנה',
					'textarea',
					array(
						'rows'      => 2,
						'new_lines' => '',
					)
				),
				coweb_field(
					'cta_link',
					'link',
					'כפתור',
					'link',
					array(
						'return_format' => 'array',
						'required'      => 1,
					)
				),
				coweb_field(
					'cta_image',
					'image',
					'תמונה',
					'image',
					array(
						'return_format' => 'array',
						'preview_size'  => 'medium',
						'mime_types'    => 'jpg,jpeg,png,webp',
						'instructions'  => 'אופציונלי. מוצגת בצד שמאל, ליד הטקסט. הטקסט החלופי נלקח מספריית המדיה. בלי תמונה הטקסט תופס את כל הרוחב.',
					)
				),
			),
		),

		// ── page_hero ────────────────────────────────────────────────────────
		'layout_page_hero' => array(
			'key'        => 'layout_page_hero',
			'name'       => 'page_hero',
			'label'      => 'Hero לעמוד פנימי',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_background_image_field( 'ph' ),
				// The home page's photo hero on an inner page — `about`, since
				// 2026-12-05. Off by default, so every other inner page keeps
				// the flat band it had.
				coweb_field(
					'ph_photo_layout',
					'photo_layout',
					'תמונה מלאה',
					'true_false',
					array(
						'ui'           => 1,
						'instructions' => 'כמו בדף הבית: רצועה בגובה כמעט מסך, התמונה בצד שמאל והטקסט בעמודה צרה מימין. פועל רק כשיש תמונת רקע.',
					)
				),
				// Figma `about` (15:62, 2026-09 revision) draws a single accent
				// label where the other inner pages draw the trail. Optional:
				// empty keeps the breadcrumbs, set replaces them — same trade
				// `doc_hero` makes.
				coweb_field(
					'ph_eyebrow',
					'eyebrow',
					'תווית עליונה',
					'text',
					array(
						'instructions' => 'לא חובה. כשממולא, מוצג במקום פירורי הלחם — "אודות".',
					)
				),
				coweb_field(
					'ph_title',
					'title',
					'כותרת העמוד',
					'text',
					array(
						'required'     => 1,
						'instructions' => 'זו ה־h1. פירורי הלחם נוצרים לבד מהיררכיית העמודים — אין שדה לזה, ובכוונה.',
					)
				),
				coweb_field(
					'ph_intro',
					'intro',
					'פסקת פתיחה',
					'textarea',
					array(
						'rows'      => 3,
						'new_lines' => '',
					)
				),
				// "למי זה מתאים" on a work type's page (2026-12-13): a label and
				// a few short lines under the intro. Empty, the band is unchanged.
				coweb_field(
					'ph_points_label',
					'points_label',
					'כותרת הרשימה',
					'text',
					array(
						'instructions' => 'לא חובה. למשל "למי זה מתאים". מוצגת מעל הרשימה שלמטה.',
					)
				),
				coweb_field(
					'ph_points',
					'points',
					'רשימה קצרה',
					'repeater',
					array(
						'layout'       => 'table',
						'max'          => 5,
						'button_label' => 'הוספת שורה',
						'instructions' => 'לא חובה. שורה קצרה לכל פריט, עד חמש.',
						'sub_fields'   => array(
							coweb_field( 'ph_point_text', 'text', 'שורה', 'text' ),
						),
					)
				),
				coweb_field(
					'ph_points_style',
					'points_style',
					'תצוגת הרשימה',
					'select',
					array(
						'choices'       => array(
							'list' => 'רשימה מתחת לפתיחה',
							'panel' => 'לוח בצד הטקסט',
							'cards' => 'כרטיסים בשורה',
						),
						'default_value' => 'list',
						'return_format' => 'value',
						'instructions'  => 'איך מוצגת הרשימה הקצרה. בלי רשימה אין לזה השפעה.',
					)
				),
				coweb_field(
					'ph_tags',
					'tags',
					'תגיות',
					'repeater',
					array(
						'layout'       => 'table',
						'button_label' => 'הוספת תגית',
						'instructions' => 'לשימוש בעמוד פרויקט. אלה תוויות, לא קישורי סינון.',
						'sub_fields'   => array(
							coweb_field( 'ph_tag_label', 'label', 'תגית', 'text' ),
						),
					)
				),
			),
		),

		// ── doc_hero ─────────────────────────────────────────────────────────
		//
		// The band at the top of a document page — Figma `page / content`
		// (22:160), whose hero frame is *not* the `page-hero` component any
		// more. It carries an accent eyebrow where the component carries the
		// breadcrumb trail, a Display title where the component carries H1, a
		// last-updated line, and the photo runs full bleed with the ember glow
		// the component never had. See `doc-hero.twig` for why it is its own
		// layout rather than four conditionals inside `page_hero`.
		'layout_doc_hero' => array(
			'key'        => 'layout_doc_hero',
			'name'       => 'doc_hero',
			'label'      => 'Hero למסמך',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_background_image_field( 'dh' ),
				coweb_field(
					'dh_eyebrow',
					'eyebrow',
					'תווית עליונה',
					'text',
					array(
						'instructions' => 'משפחת המסמך — "מסמכים", "תנאים". זה לא פירורי לחם: המסך הזה מוותר עליהם בכוונה.',
					)
				),
				coweb_field(
					'dh_title',
					'title',
					'כותרת העמוד',
					'text',
					array(
						'required'     => 1,
						'instructions' => 'זו ה־h1.',
					)
				),
				coweb_field(
					'dh_updated',
					'updated',
					'עודכן לאחרונה',
					'text',
					array(
						'instructions' => 'שורה חופשית, כפי שהיא מוצגת — "עודכן לאחרונה: 24.08.2026". במסמך משפטי התאריך הוא תוכן, לא מטא־דאטה של וורדפרס: הוא משתנה כשהנוסח משתנה ולא כשמתקנים פסיק.',
					)
				),
			),
		),

		// ── media_full ───────────────────────────────────────────────────────
		'layout_media_full' => array(
			'key'        => 'layout_media_full',
			'name'       => 'media_full',
			'label'      => 'תמונה רחבה',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'mf_image',
					'image',
					'תמונה',
					'image',
					array(
						'return_format' => 'array',
						'required'      => 1,
						'instructions'  => 'הטקסט החלופי נלקח מספריית המדיה. מלאו אותו שם.',
					)
				),
				coweb_field( 'mf_caption', 'caption', 'כיתוב', 'text' ),
				coweb_field(
					'mf_width',
					'width',
					'רוחב',
					'select',
					array(
						'choices'       => array(
							'wide'   => 'רחב (1200)',
							'narrow' => 'מידת מאמר (760)',
						),
						'default_value' => 'wide',
					)
				),
			),
		),

		// ── stat_row ─────────────────────────────────────────────────────────
		'layout_stat_row' => array(
			'key'        => 'layout_stat_row',
			'name'       => 'stat_row',
			'label'      => 'שורת נתונים',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'sr_stats',
					'stats',
					'נתונים',
					'repeater',
					array(
						'layout'       => 'table',
						'max'          => 4,
						'button_label' => 'הוספת נתון',
						'instructions' => 'כל מספר כאן הוא טענה על עבודה אמיתית. אם אי אפשר למדוד אותו — עדיף למחוק את השורה מאשר לעגל.',
						'sub_fields'   => array(
							coweb_field(
								'sr_value',
								'value',
								'ערך',
								'text',
								array(
									'required'     => 1,
									'instructions' => 'למשל 4, ‎40+‎ או 1.4s',
								)
							),
							coweb_field(
								'sr_label',
								'label',
								'תווית',
								'text',
								array( 'required' => 1 )
							),
						),
					)
				),
			),
		),

		// ── text_blocks ──────────────────────────────────────────────────────
		'layout_text_blocks' => array(
			'key'        => 'layout_text_blocks',
			'name'       => 'text_blocks',
			'label'      => 'בלוקי טקסט',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'tb_blocks',
					'blocks',
					'בלוקים',
					'repeater',
					array(
						'layout'       => 'block',
						'button_label' => 'הוספת בלוק',
						'sub_fields'   => array(
							coweb_field( 'tb_heading', 'heading', 'כותרת', 'text' ),
							coweb_field(
								'tb_body',
								'body',
								'תוכן',
								'wysiwyg',
								array(
									'tabs'         => 'all',
									'media_upload' => 0,
									'toolbar'      => 'basic',
								)
							),
						),
					)
				),
			),
		),

		// ── stack_list ───────────────────────────────────────────────────────
		//
		// Figma `content` (2098:238) on `about`, formerly `stack-list` (15:74):
		// a `section-header` over a wrapping row of tool chips. The 2026-09
		// revision replaced the lone mono label with the full eyebrow / heading
		// / intro trio. The chips are frames in the file, not `tag-chip`
		// instances — `surface/raised`, `radius/md`, Mono/Label — so they are
		// this section's own items rather than that component.
		//
		// A repeater of one text field, so an editor reorders tools by dragging
		// rows; nothing about a chip depends on its position.
		'layout_stack_list' => array(
			'key'        => 'layout_stack_list',
			'name'       => 'stack_list',
			'label'      => 'רשימת כלים',
			'display'    => 'block',
			'sub_fields' => array(
				...coweb_section_header_fields( 'sl' ),
				coweb_field(
					'sl_items',
					'items',
					'כלים',
					'repeater',
					array(
						'layout'       => 'table',
						'min'          => 1,
						'button_label' => 'הוספת כלי',
						'sub_fields'   => array(
							coweb_field(
								'sl_item_label',
								'label',
								'שם הכלי',
								'text',
								array( 'required' => 1 )
							),
						),
					)
				),
			),
		),

		// ── timeline ─────────────────────────────────────────────────────────
		//
		// Figma `timeline` (15:95) on `about`: rows of year · title · one line,
		// separated by a `border/subtle` rule. The year is authored — it is a
		// fact about the entry, not its position — but the order is the
		// repeater's, so rows are written oldest first and dragged into place.
		//
		// The 2026-09 revision added a visible `section-header` over the list,
		// ruled off with `border/subtle`. The heading is the h2 and the entry
		// titles are h3.
		'layout_timeline' => array(
			'key'        => 'layout_timeline',
			'name'       => 'timeline',
			'label'      => 'ציר זמן',
			'display'    => 'block',
			'sub_fields' => array(
				...coweb_section_header_fields( 'tl' ),
				coweb_field(
					'tl_entries',
					'entries',
					'שורות',
					'repeater',
					array(
						'layout'       => 'block',
						'min'          => 1,
						'button_label' => 'הוספת שורה',
						'instructions' => 'מהמוקדם למאוחר. הסדר כאן הוא הסדר על המסך.',
						'sub_fields'   => array(
							coweb_field(
								'tl_year',
								'year',
								'שנה',
								'text',
								array(
									'required'     => 1,
									'maxlength'    => 9,
									'instructions' => 'ארבע ספרות, או טווח קצר כמו 2016–2018.',
								)
							),
							coweb_field(
								'tl_title',
								'title',
								'כותרת',
								'text',
								array( 'required' => 1 )
							),
							coweb_field(
								'tl_text',
								'text',
								'תיאור',
								'textarea',
								array(
									'rows'      => 2,
									'new_lines' => '',
								)
							),
						),
					)
				),
			),
		),

		// ── media_text ───────────────────────────────────────────────────────
		'layout_media_text' => array(
			'key'        => 'layout_media_text',
			'name'       => 'media_text',
			'label'      => 'תמונה וטקסט',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'mt_body',
					'body',
					'תוכן',
					'wysiwyg',
					array(
						'tabs'         => 'all',
						'media_upload' => 0,
						'toolbar'      => 'basic',
					)
				),
				coweb_field(
					'mt_image',
					'image',
					'תמונה',
					'image',
					array( 'return_format' => 'array' )
				),
				coweb_field(
					'mt_media_start',
					'media_start',
					'תמונה בצד ההתחלה',
					'true_false',
					array(
						'ui'           => 1,
						'instructions' => 'כברירת מחדל התמונה בצד הסיום (שמאל בעברית).',
					)
				),
			),
		),

		// ── rich_text ────────────────────────────────────────────────────────
		'layout_rich_text' => array(
			'key'        => 'layout_rich_text',
			'name'       => 'rich_text',
			'label'      => 'תוכן חופשי',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'rt_content',
					'content',
					'תוכן',
					'wysiwyg',
					array(
						'tabs'         => 'all',
						'media_upload' => 1,
						'instructions' => 'לעמודי תוכן כמו הצהרת נגישות או תנאי שימוש.',
					)
				),
			),
		),

		// ── page_content ─────────────────────────────────────────────────────
		//
		// The page's own content, shortcodes run — which is how the shop's
		// cart, checkout and account pages stay `sections` pages like every
		// other: a `page_hero` row an editor writes, then this row, which
		// prints what the shortcode in the page content renders.
		//
		// No fields, because there is nothing to author: the content is the
		// page's. The message is the whole editor-facing interface.
		'layout_page_content' => array(
			'key'        => 'layout_page_content',
			'name'       => 'page_content',
			'label'      => 'תוכן העמוד',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'pc_note',
					'',
					'תוכן העמוד',
					'message',
					array(
						'message'   => 'מציג את תוכן העמוד עצמו, כולל shortcode. משמש את עמודי החנות: סל הקניות, הקופה והחשבון שלי.',
						'new_lines' => '',
					)
				),
			),
		),

		// ── doc_note ─────────────────────────────────────────────────────────
		//
		// Figma `accessibility-contact` (22:196) — the panel that closes the
		// accessibility statement. Named for what it is rather than for the one
		// document that uses it: a labelled contact block at the end of a legal
		// page is the same object on a terms or a privacy page.
		//
		// Three plain text fields, not a wysiwyg. The frame draws exactly three
		// lines with three different type styles, and a wysiwyg would let an
		// editor produce four paragraphs that all look the same.
		'layout_doc_note' => array(
			'key'        => 'layout_doc_note',
			'name'       => 'doc_note',
			'label'      => 'פאנל סיום למסמך',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'dn_heading',
					'heading',
					'כותרת',
					'text',
					array(
						'instructions' => 'ה־h2 שמעל הפאנל. כתבו אותה כאן ולא בסוף התוכן החופשי שמעל — אחרת היא נוחתת מרחק סקשן שלם מהפאנל שהיא מכותרת.',
					)
				),
				coweb_field(
					'dn_label',
					'label',
					'תווית',
					'text',
					array(
						'required'     => 1,
						'instructions' => 'שורת מונו בצבע המותג — "רכז הנגישות".',
					)
				),
				coweb_field(
					'dn_text',
					'text',
					'שורת הפרטים',
					'text',
					array(
						'required'     => 1,
						'instructions' => 'שם, אימייל וטלפון בשורה אחת. פתחו בעברית — שורה שמתחילה באות לטינית הופכת את כיוון הפסקה.',
					)
				),
				coweb_field(
					'dn_note',
					'note',
					'הערה',
					'text',
					array(
						'instructions' => 'שורת המשך קטנה — זמן מענה, למשל.',
					)
				),
			),
		),

		// ── contact_block ────────────────────────────────────────────────────
		'layout_contact_block' => array(
			'key'        => 'layout_contact_block',
			'name'       => 'contact_block',
			'label'      => 'טופס יצירת קשר',
			'display'    => 'block',
			'sub_fields' => array(
				coweb_field(
					'cb_details',
					'details',
					'פרטי קשר',
					'repeater',
					array(
						'layout'       => 'table',
						'button_label' => 'הוספת פרט',
						'instructions' => 'שדות הטופס עצמם קבועים בתבנית — הם מחוברים למטפל בצד השרת ולא ניתנים לעריכה מכאן.',
						'sub_fields'   => array(
							coweb_field(
								'cb_label',
								'label',
								'תווית',
								'text',
								array( 'required' => 1 )
							),
							coweb_field(
								'cb_value',
								'value',
								'ערך',
								'text',
								array( 'required' => 1 )
							),
							coweb_field(
								'cb_url',
								'url',
								'קישור',
								'text',
								array( 'instructions' => 'אופציונלי. למשל mailto: או tel:' )
							),
							coweb_field(
								'cb_ltr',
								'ltr',
								'משמאל לימין',
								'true_false',
								array(
									'ui'           => 1,
									'instructions' => 'סמנו עבור אימייל, טלפון או כתובת אתר.',
								)
							),
						),
					)
				),
			),
		),
	);
}

add_action(
	'acf/include_fields',
	static function (): void {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		// ── Page sections ────────────────────────────────────────────────────
		acf_add_local_field_group(
			array(
				'key'                   => 'group_coweb_sections',
				'title'                 => 'סקשנים',
				'menu_order'            => 0,
				'position'              => 'normal',
				'style'                 => 'seamless',
				'label_placement'       => 'top',
				'hide_on_screen'        => array( 'the_content' ),

				// Pages and case studies both compose from the same section
				// stack. Posts do not — an article body is prose.
				'location'              => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'page',
						),
					),
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'work',
						),
					),
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'plugin',
						),
					),
					// A work type's page (/work/sites/) is a term, not a post,
					// and since 2026-12-13 it composes from the same stack.
					array(
						array(
							'param'    => 'taxonomy',
							'operator' => '==',
							'value'    => 'work_type',
						),
					),
				),
				'fields'                => array(
					coweb_field(
						'sections',
						'sections',
						'סקשנים',
						'flexible_content',
						array(
							'button_label' => 'הוספת סקשן',
							'layouts'      => coweb_section_layouts(),
						)
					),
				),
			)
		);

		// ── Site settings ────────────────────────────────────────────────────
		acf_add_local_field_group(
			array(
				'key'       => 'group_coweb_options',
				'title'     => 'הגדרות אתר',
				'location'  => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => 'coweb-settings',
						),
					),
				),
				'fields'    => array(
					coweb_field(
						'opt_header_cta',
						'header_cta',
						'כפתור בהדר',
						'link',
						array( 'return_format' => 'array' )
					),
					coweb_field( 'opt_email', 'contact_email', 'אימייל', 'email' ),
					coweb_field(
						'opt_phone',
						'contact_phone',
						'טלפון',
						'text',
						array( 'instructions' => 'מוצג כפי שהוקלד, ומוצג תמיד משמאל לימין.' )
					),
					coweb_field( 'opt_linkedin', 'linkedin_url', 'לינקדאין', 'url' ),
					coweb_field(
						'opt_share_image',
						'share_image',
						'תמונת שיתוף',
						'image',
						array(
							'return_format' => 'array',
							'instructions'  => 'מוצגת כשמשתפים קישור לאתר בוואטסאפ, בלינקדאין ובסלאק. 1200×630. עמוד עם תמונה ראשית משתמש בה במקום.',
						)
					),
					/*
					 * The work index is a query, not a page: there is no
					 * `sections` row to hold its hero background, so the one
					 * photo Figma puts behind that band lives here. Same helper,
					 * same partial, same modifier as a section background.
					 */
					coweb_background_image_field(
						'opt_work_archive',
						'work_archive_background_image',
						'תמונת רקע — ארכיון עבודות'
					),
					/*
					 * Same reasoning for the posts index. `blog / index` draws
					 * the same full-bleed photo band behind its hero, and the
					 * posts index is `is_home()` — a query with no `sections`
					 * row either. One field per archive rather than one shared
					 * field: the two bands carry different photography in
					 * Figma, and an editor would have no way to tell which
					 * archive a shared field was about.
					 */
					coweb_background_image_field(
						'opt_blog_archive',
						'blog_archive_background_image',
						'תמונת רקע — ארכיון הבלוג'
					),
					coweb_field(
						'opt_404_link',
						'not_found_link',
						'קישור משני בעמוד 404',
						'link',
						array(
							'return_format' => 'array',
							'instructions'  => 'לרוב עמוד העבודות. אם ריק — מוצג רק הכפתור לעמוד הבית.',
						)
					),
					/*
					 * Figma puts a cta-band at the foot of `blog-single`, but an
					 * article is not built from sections — there is no ACF row to
					 * carry it. A group here gives the same three fields the
					 * cta_band layout has, so single.twig can hand it straight to
					 * the existing partial without a second template.
					 */
					coweb_cta_group_field( 'article_cta', 'רצועת סיום בכתבות', 'מוצגת בסוף כל פוסט בבלוג. בלי קישור — לא מוצגת כלל.' ),
					/*
					 * The same band for the two indexes that are queries and
					 * so have no `sections` row to end with one: the work
					 * index (and a work type with no rows of its own), and
					 * the blog index with its category archives.
					 */
					coweb_cta_group_field( 'work_archive_cta', 'רצועת סיום בעמוד העבודות', 'מוצגת בסוף עמוד העבודות, ובסוף סוג עבודה שאין לו סקשנים משלו. בלי קישור — לא מוצגת כלל.' ),
					coweb_cta_group_field( 'blog_archive_cta', 'רצועת סיום בבלוג', 'מוצגת בסוף עמוד הבלוג ועמודי הקטגוריות. בלי קישור — לא מוצגת כלל.' ),
				),
			)
		);
	}
);

/**
 * An options group with the four fields of the `cta_band` layout, so a
 * template that is not built from sections can hand it to `cta-band.twig`.
 * Keys are `opt_<name>_<field>`, which is what `article_cta` always had.
 */
function coweb_cta_group_field( string $name, string $label, string $instructions ): array {
	return coweb_field(
		'opt_' . $name,
		$name,
		$label,
		'group',
		array(
			'instructions' => $instructions,
			'sub_fields'   => array(
				coweb_field( 'opt_' . $name . '_heading', 'heading', 'כותרת', 'text' ),
				coweb_field( 'opt_' . $name . '_sub', 'sub', 'משפט משנה', 'textarea', array( 'rows' => 2 ) ),
				coweb_field( 'opt_' . $name . '_link', 'link', 'כפתור', 'link', array( 'return_format' => 'array' ) ),
				coweb_field(
					'opt_' . $name . '_image',
					'image',
					'תמונה',
					'image',
					array(
						'return_format' => 'array',
						'preview_size'  => 'medium',
						'mime_types'    => 'jpg,jpeg,png,webp',
						'instructions'  => 'אופציונלי. מוצגת בצד שמאל, ליד הטקסט.',
					)
				),
			),
		)
	);
}
