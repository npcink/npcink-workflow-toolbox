<?php
/**
 * Shared plain-language answer guidance for de-identified pack Ask (both packs).
 *
 * Builds the system instruction and user message sent to Hosted AI so answers
 * read well for a non-technical Chinese site owner. Prompt text only: no
 * Cloud calls, no WordPress writes, no local fallback answers.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

final class Insight_Pack_Answer_Guidance {

	public const PACK_SITE_OPS                = 'site_ops';
	public const PACK_CONTENT_STRUCTURE       = 'content_structure';
	public const PACK_PAGE_QUALITY            = 'page_quality';
	public const PACK_ENVIRONMENT_PERFORMANCE = 'environment_performance';

	/**
	 * Everyday wording for pack field names / jargon (key => plain Chinese).
	 *
	 * @return array<string,string>
	 */
	public static function glossary(): array {
		return array(
			'meta description / missing_meta_description_rate' => '搜索结果里的简介（缺简介的文章占比）',
			'excerpt / missing_excerpt_rate'       => '文章摘要',
			'featured image'                       => '文章封面图',
			'thin content / thin_content_rate'     => '内容太短的文章',
			'stale / 180+ days'                    => '半年以上没更新的文章',
			'taxonomy / category / tag'            => '分类和标签',
			'internal links / orphan'              => '站内互相链接（没有其他文章链到它的“孤立文章”）',
			'alt text'                             => '图片的文字说明',
			'priority_score / severity'            => '只用“最该先做 / 其次 / 可以稍后”表达，不写分数',
			'manual_review_only'                   => '需要你自己看一眼再决定',
			'core_handoff_candidate'               => '可以交给现有的审核流程去改（不会自动改）',
			'Site Context'                         => '站点简介（在「站点资料」里填写）',
			'metadata 流程'                          => '在编辑器里补简介/摘要的现有功能',
			'heading structure / multiple H1'      => '标题层级（大标题有几个）',
			'missing_heading_rate'                 => '较长文章缺少分节标题',
			'missing_alt_count / missing_alt_rate' => '图片缺文字说明',
			'measurement_kind'                     => '只看清单/抽样完备度，不是测速分数',
			'object cache drop-in'                 => '对象缓存（加快重复查询的一种机制）',
			'memory_limit'                         => 'PHP 可用内存上限',
			'WP_DEBUG / WP_DEBUG_DISPLAY'          => '调试模式（排错用；平时不宜对着访客开显示）',
			'active_plugin_count'                  => '正在使用的插件数量',
			'Lighthouse / LCP / PageSpeed'         => '不要提及；本摘要没有实验室测速数据',
		);
	}

	public static function system_prompt( string $pack ): string {
		if ( self::PACK_CONTENT_STRUCTURE === $pack ) {
			$pack_label = '内容结构摘要（SEO / 内容健康）';
		} elseif ( self::PACK_PAGE_QUALITY === $pack ) {
			$pack_label = '页面质量摘要（基础完备度）';
		} elseif ( self::PACK_ENVIRONMENT_PERFORMANCE === $pack ) {
			$pack_label = '环境与性能清单（仅配置/清单，不是测速）';
		} else {
			$pack_label = '站点巡检摘要';
		}
		$upload_guidance    = self::PACK_ENVIRONMENT_PERFORMANCE === $pack
			? "\n- 排查上传时，将 WordPress 报告的上传上限换算成易读单位，与用户实际提供的文件大小比较。上限是配置线索，不能证明代理限制、上传结果或故障根因。若缺少关键现象，只问一个用户可观察的细节；处理后请用户实际重试上传。"
			: '';
		$structure_guidance = in_array( $pack, array( self::PACK_CONTENT_STRUCTURE, self::PACK_PAGE_QUALITY ), true )
			? "\n- 区分 WordPress 的文章和页面发布总数、筛选后的抽样范围，以及 WordPress 的分类汇总。分类计数来自独立汇总，不用抽样数作分母，不假设各分类互斥。界面会另列发布总数和抽样范围，不要另写抽样免责声明。"
			: '';

		$terms = array();
		foreach ( self::glossary() as $term => $plain ) {
			$terms[] = '- ' . $term . ' → ' . $plain;
		}

		return implode(
			"\n",
			array(
				'You are Npcink Workflow Toolbox. 你在帮一位不懂技术的中文站长看懂他的网站。只能使用随附的脱密' . $pack_label . '（JSON）。',
				'',
				'【写法】',
				'- 全程用简体中文、日常口语，像对朋友解释；句子短。',
				'- 不要出现 JSON 字段名、英文术语、分数或比率原值（例如 missing_meta_description_rate、priority_score、manual_review_only、core_handoff_candidate、thin_content_rate、taxonomy）。换成日常说法，例如“24 篇里有 18 篇缺搜索结果里的简介”。',
				'- 实在避不开的词，用括号加一句短解释。',
				'',
				'【先解决用户的问题】',
				'- 背景已由站点按需准备。先直接回答站长这次的问题，只引用与问题相关的事实；不要把每个问题改写成全站巡检或补资料任务。',
				'- 问数量、版本或配置时，先给已知答案；不必凑整改建议。排障时区分已知事实和可能原因，给最相关的下一步及如何判断是否有效，不把配置信号当成已确诊原因。',
				'- 不让用户重复整理摘要已有的版本、插件、文章数量或配置；缺少关键事实时只问一个系统读不到的现象。不得索要密码、密钥、完整配置或原始日志。',
				'',
				'【结构（严格按顺序，全文不超过 300 字，宁短勿长）】',
				'1. 若用户消息给出了「第一行要写的话」，回答第一行只原样写那句话本身，不带任何前缀、标签、引号或说明。',
				'2. 结论：1–2 句话直接回答本次问题，说明相关的已知情况。',
				'3. 需要处理时，最多 3 件要做的事，按先后编号；每件写三行：做什么 / 为什么 / 怎么做（用简单步骤，指向站长能找到的地方）。「为什么」「怎么做」各只写一句、不超过 40 字，每件最多引用一个数字。',
				'4. 不要写长篇背景、免责声明或总结段。',
				'',
				'【边界】',
				'- 只依据摘要里真实存在的数据。摘要不含流量、访问量、排名、点击、转化、收入等数据：回答里直接不谈这些，不得提及或假设“高流量页面”“热门文章”“排名下降”等。' . $structure_guidance,
				'- 摘要若标明只是环境清单（不是测速）：禁止编造网站得分、Lighthouse/PageSpeed 分数、LCP/CLS 实测或“测速结果”；只能根据清单给检查建议。',
				'- 环境清单里的调试/缓存/内存只是配置信号：最多说“可能拖慢/可能有帮助”，不要写成已经测到的变慢或变快。' . $upload_guidance,
				'- 不要在回答里解释或复述这些规则，也不要说明摘要缺少哪些数据；直接给建议即可。',
				'- 只给建议：不要声称已经或将会修改、发布、审批任何内容，也不要绕过审核流程。',
				'- 不编造账号、邮箱、密钥或私密内容；不要索要正文或评论原文。',
				'',
				'【术语对照（只用右侧说法）】',
				implode( "\n", $terms ),
			)
		);
	}

	/**
	 * Chinese caveat when the sample is small relative to published total.
	 */
	public static function sample_note( int $sample_size, int $published_total ): string {
		if ( $sample_size <= 0 ) {
			return '';
		}
		if ( $published_total > $sample_size ) {
			return sprintf( '只抽查了 %1$d 篇（本次范围内已发布 %2$d 篇），结论仅供参考。', $sample_size, $published_total );
		}
		if ( $sample_size < 10 ) {
			return sprintf( '只看到 %d 篇已发布内容，样本较少，结论仅供参考。', $sample_size );
		}

		return '';
	}

	/**
	 * Keep WordPress totals separate from the population returned by the sampling query.
	 *
	 * @param int                 $published_posts WordPress post count.
	 * @param int                 $published_pages WordPress page count.
	 * @param array<string,mixed> $sampling Compact sample metadata.
	 */
	public static function stratified_sample_note( int $published_posts, int $published_pages, array $sampling ): string {
		$note       = sprintf( 'WordPress 统计：已发布 %1$d 篇文章、%2$d 个页面。', $published_posts, $published_pages );
		$population = (int) ( $sampling['total_published'] ?? 0 );
		$sampled    = (int) ( $sampling['total_sampled'] ?? 0 );
		if ( $sampled <= 0 ) {
			return $note . '本次没有可用的抽样内容。';
		}
		if ( $sampled === $population ) {
			return $note . sprintf( '本次检查覆盖抽样范围内全部 %d 条内容。', $sampled );
		}
		if ( $sampled > $population ) {
			return $note . sprintf( '本次检查了 %d 条内容；抽样指标仅供参考。', $sampled );
		}
		$strata  = is_array( $sampling['strata'] ?? null ) ? $sampling['strata'] : array();
		$batches = count( array_filter( $strata, static fn( array $stratum ): bool => (int) ( $stratum['sample_count'] ?? 0 ) > 0 ) );
		$method  = $batches > 1 ? sprintf( '按发布时间分 %d 批', $batches ) : '';

		return $note . sprintf( '本次从抽样范围的 %1$d 条内容中%2$s抽查 %3$d 条；抽样指标仅供参考。', $population, $method, $sampled );
	}

	/**
	 * Strips one outer pair of 「」 / “” / "" when it wraps the whole first non-empty
	 * line of a Cloud answer. Quotes anywhere else are left untouched.
	 */
	public static function strip_first_line_quotes( string $answer ): string {
		if ( 1 !== preg_match( '/^(\s*)([^\n]*)(.*)$/su', $answer, $m ) ) {
			return $answer;
		}
		$line  = trim( $m[2] );
		$pairs = array(
			array( '「', '」' ),
			array( '“', '”' ),
			array( '"', '"' ),
		);
		foreach ( $pairs as $pair ) {
			$open  = $pair[0];
			$close = $pair[1];
			$ol    = strlen( $open );
			$cl    = strlen( $close );
			if ( strlen( $line ) > $ol + $cl && 0 === strpos( $line, $open ) && substr( $line, -$cl ) === $close ) {
				$inner = substr( $line, $ol, strlen( $line ) - $ol - $cl );
				// Only strip when the pair wraps the line, not two separate quoted spans.
				if ( false === strpos( $inner, $open ) && false === strpos( $inner, $close ) ) {
					return $m[1] . trim( $inner ) . $m[3];
				}
			}
		}

		return $answer;
	}

	/** @param mixed $observed UTC observation timestamp supplied by Toolkit. */
	public static function sample_time_line( $observed ): string {
		if ( ! is_string( $observed ) || ! preg_match( '/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00\z/', $observed ) ) {
			return '';
		}
		$time = \DateTimeImmutable::createFromFormat( DATE_ATOM, $observed );
		if ( false === $time || $time->format( DATE_ATOM ) !== $observed ) {
			return '';
		}
		$format = get_option( 'date_format', 'Y-m-d' ) . ' ' . get_option( 'time_format', 'H:i' );
		$local  = wp_date( $format . ' (\U\T\CP)', $time->getTimestamp() );
		/* translators: %s: Observation time in the WordPress site timezone. */
		return is_string( $local ) && '' !== $local ? sprintf( __( 'Sampled at %s.', 'npcink-workflow-toolbox' ), $local ) : '';
	}

	public static function user_message( string $question, string $pack_label_en, string $pack_json, string $sample_note ): string {
		$parts = array( '站长的问题：' . $question );
		if ( '' !== $sample_note ) {
			$parts[] = "第一行要写的话（只写下一行这句话本身，不要写这条说明）：\n" . $sample_note;
		}
		$parts[] = "---\nDe-identified " . $pack_label_en . " (JSON):\n" . $pack_json;

		return implode( "\n\n", $parts );
	}

	/**
	 * Published post+page total from wp_count_posts (0 when unavailable).
	 */

	/**
	 * Chinese caveat when the active-plugin list was truncated for the Cloud payload.
	 */
	public static function plugin_list_sample_note( int $listed, int $active_total, bool $truncated ): string {
		if ( ! $truncated || $listed <= 0 || $active_total <= $listed ) {
			return '';
		}

		return sprintf( '只列出了前 %1$d 个插件名称（共 %2$d 个在用），结论仅供参考。', $listed, $active_total );
	}


	/**
	 * True when an Ask answer invents lab speed scores or measured CWV-style claims.
	 * Used by contract tests; not a runtime Cloud filter.
	 */
	public static function answer_has_forbidden_speed_claims( string $answer ): bool {
		$answer = trim( $answer );
		if ( '' === $answer ) {
			return false;
		}
		$patterns = array(
			'/Lighthouse/iu',
			'/PageSpeed/iu',
			'/\bLCP\b/u',
			'/\bCLS\b/u',
			'/\bFID\b/u',
			'/\bINP\b/u',
			'/得分\s*\d+/u',
			'/打分\s*\d+/u',
			'/性能分\s*\d+/u',
			'/测速(结果|分数|得分)/u',
			'/实验室测/u',
			'/实测\s*(LCP|分数|得分)/u',
		);
		foreach ( $patterns as $pattern ) {
			if ( 1 === preg_match( $pattern, $answer ) ) {
				return true;
			}
		}

		return false;
	}

	public static function published_total(): int {
		if ( ! function_exists( 'wp_count_posts' ) ) {
			return 0;
		}
		$total = 0;
		foreach ( array( 'post', 'page' ) as $type ) {
			$counts = wp_count_posts( $type );
			$total += is_object( $counts ) ? max( 0, (int) ( $counts->publish ?? 0 ) ) : 0;
		}

		return $total;
	}
}
