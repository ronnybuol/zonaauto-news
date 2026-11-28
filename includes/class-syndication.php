<?php
defined('ABSPATH') || exit;

/** Isolated RSS syndication: no AI, no Facebook, no legacy option changes. */
class ZonAuto_Syndication {
    const HOOK = 'zonauto_run_syndication';
    const OPTION = 'zonauto_direct_sources';
    const FEATURED_MAX_BYTES = 300000;

    public static function init(): void {
        add_action(self::HOOK, [__CLASS__, 'run']);
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_post_zonauto_direct_save', [__CLASS__, 'save']);
        add_action('admin_post_zonauto_direct_test', [__CLASS__, 'test']);
        add_action('admin_post_zonauto_direct_unlock', [__CLASS__, 'unlock']);
        add_action('admin_post_zonauto_direct_retry_image', [__CLASS__, 'retry_image']);
        add_filter('wp_sitemaps_posts_query_args', [__CLASS__, 'sitemap_args'], 10, 2);
        add_action('pre_get_posts', [__CLASS__, 'exclude_home']);
        add_action('transition_post_status', [__CLASS__, 'sync_status'], 10, 3);
        add_filter('wpseo_robots_array', [__CLASS__, 'rank_robots']);
        add_filter('rank_math/frontend/robots', [__CLASS__, 'rank_robots']);
        if (!empty(self::sources()['apoc']['enabled']) && !wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time()+60, 'every_15_minutes', self::HOOK);
        }
    }
    public static function sources(): array {
        return (array)get_option(self::OPTION, []);
    }
    public static function deactivate(): void {
        wp_clear_scheduled_hook(self::HOOK);
    }
    public static function menu(): void {
        add_submenu_page('zonauto-news', 'Direct Syndication', 'Direct Syndication', 'manage_options', 'zonauto-direct', [__CLASS__, 'page']);
    }
    public static function page(): void {
        if (!current_user_can('manage_options')) return;
        $s = self::sources()['apoc'] ?? [];
        $default_cat=get_category_by_slug('siaran-pers');
        $default_author=get_user_by('login','apocwire');
        echo '<div class="wrap"><h1>ZonAuto Direct Syndication</h1><p>APOC Wire — full RSS content, no AI. Test imports one draft.</p>';
        if (isset($_GET['direct_result'])) echo '<p>'.esc_html(sanitize_text_field(wp_unslash($_GET['direct_result']))).'</p>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="zonauto_direct_save">';
        wp_nonce_field('zonauto_direct_save');
        echo '<p>RSS: https://apocwire.com/id/rss.xml</p><p>Category: ';
        wp_dropdown_categories(['name'=>'category','hide_empty'=>0,'selected'=>(int)($s['category']??($default_cat?$default_cat->term_id:0)),'show_option_none'=>'Select category','option_none_value'=>0]);
        echo '</p><p>Author: ';
        wp_dropdown_users(['name'=>'author','selected'=>(int)($s['author']??($default_author?$default_author->ID:get_current_user_id())),'capability'=>'edit_posts']);
        echo '</p><p><label><input type="checkbox" name="enabled" value="1" '.checked(!empty($s['enabled']),true,false).'> Enable scheduled imports</label></p>';
        echo '<p><label><input type="checkbox" name="publish" value="1" '.checked(!empty($s['publish']),true,false).'> Publish automatically instead of draft</label></p>';
        echo '<p><label><input type="checkbox" name="index" value="1" '.checked(!empty($s['index']),true,false).'> Allow search indexing (confirm with partner)</label></p>';
        echo '<p>Isi penuh wajib tersedia dalam content:encoded (RSS). Artikel ringkas tidak diterbitkan.</p>';
        echo '<p><label><input type="checkbox" name="exclude_home" value="1" '.checked($s['exclude_home']??true,true,false).'> Sembunyikan dari daftar berita utama homepage</label></p>';
        echo '<p>Featured image: maksimum 300 KB. Maksimum 5 rilis setiap eksekusi. Facebook dan AI tidak digunakan.</p><p>Impor terjadwal hanya mengambil rilis sejak pertama diaktifkan. Uji coba dapat mengambil satu rilis lama sebagai draft.</p>';
        submit_button('Simpan pengaturan'); echo '</form><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="zonauto_direct_test">';
        wp_nonce_field('zonauto_direct_test'); submit_button('Impor satu draft', 'secondary'); echo '</form>';
        $last=get_option('zonauto_direct_last_run',[]);
        if ($last) echo '<h2>Eksekusi terakhir</h2><pre>'.esc_html(wp_json_encode($last,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre>';
        echo '<p><a href="'.esc_url(admin_url('edit.php?category_name=siaran-pers')).'">Lihat artikel Siaran Pers</a></p>';
        $failed=get_posts(['post_type'=>'post','post_status'=>'draft','meta_key'=>'_zonauto_direct_image_error','numberposts'=>20,'suppress_filters'=>false]);
        if ($failed) {
            echo '<h2>Draft yang perlu pemeriksaan gambar</h2><table class="widefat striped"><tbody>';
            foreach ($failed as $post) {
                echo '<tr><td><a href="'.esc_url(get_edit_post_link($post->ID,'raw')).'">'.esc_html($post->post_title).'</a></td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="zonauto_direct_retry_image"><input type="hidden" name="post_id" value="'.esc_attr($post->ID).'">';
                wp_nonce_field('zonauto_direct_retry_image_'.$post->ID);
                submit_button('Ulangi impor gambar','secondary','submit',false);
                echo '</form></td></tr>';
            }
            echo '</tbody></table>';
        }
        if (get_option('zonauto_direct_lock')) { echo '<p>Lock aktif. Pemulihan manual tersedia setelah 30 menit; pastikan tidak ada proses berjalan.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="zonauto_direct_unlock">'; wp_nonce_field('zonauto_direct_unlock'); submit_button('Pulihkan lock lama','secondary'); echo '</form>'; }
        echo '</div>';
    }
    public static function save(): void {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('zonauto_direct_save');
        $cat = absint($_POST['category']??0); $author=absint($_POST['author']??0);
        if (!$cat || !term_exists($cat,'category') || !$author || !user_can($author,'edit_posts')) wp_die('Select valid category and author.');
        $old=self::sources()['apoc']??[];
        $start_at=(int)($old['start_at']??0);
        if (!$start_at && !empty($_POST['enabled'])) $start_at=time();
        update_option(self::OPTION,['apoc'=>['category'=>$cat,'author'=>$author,'enabled'=>!empty($_POST['enabled']),'publish'=>!empty($_POST['publish']),'index'=>!empty($_POST['index']),'exclude_home'=>!empty($_POST['exclude_home']),'start_at'=>$start_at]],false);
        if (empty($_POST['enabled'])) self::deactivate();
        elseif (!wp_next_scheduled(self::HOOK)) wp_schedule_event(time()+60,'every_15_minutes',self::HOOK);
        wp_safe_redirect(admin_url('admin.php?page=zonauto-direct')); exit;
    }
    public static function unlock(): void {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('zonauto_direct_unlock');
        $lock=(int)get_option('zonauto_direct_lock',0);
        if ($lock && time()-$lock>=1800) delete_option('zonauto_direct_lock');
        wp_safe_redirect(admin_url('admin.php?page=zonauto-direct')); exit;
    }
    public static function retry_image(): void {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        $id=absint($_POST['post_id']??0);
        check_admin_referer('zonauto_direct_retry_image_'.$id);
        if (get_post_type($id)!=='post' || get_post_status($id)!=='draft' || !get_post_meta($id,'_zonauto_direct_key',true)) wp_die('Bukan draft Direct Syndication.');
        $url=(string)get_post_meta($id,'_zonauto_direct_image_url',true);
        $result='Tidak ada URL gambar atau impor sedang berjalan.';
        if ($url && add_option('zonauto_direct_lock',time(),'','no')) {
            try {
                if (has_post_thumbnail($id)) {
                    $result='Featured image sudah ada; periksa ukuran secara manual.';
                } elseif (self::featured_image($id,$url,get_the_title($id))) {
                    delete_post_meta($id,'_zonauto_direct_image_error');
                    $result='Gambar berhasil diimpor. Artikel tetap draft.';
                } else $result='Impor gambar gagal. Artikel tetap draft.';
            } catch (Throwable $e) {
                $result='Impor gambar gagal. Artikel tetap draft.';
                error_log('[ZonAuto Direct] '.$e->getMessage());
            } finally { delete_option('zonauto_direct_lock'); }
        }
        wp_safe_redirect(add_query_arg('direct_result',$result,admin_url('admin.php?page=zonauto-direct'))); exit;
    }
    public static function sitemap_args(array $args,string $type): array {
        if ($type!=='post') return $args;
        $previous=(array)($args['meta_query']??[]);
        $exclude=['relation'=>'OR',['key'=>'_zonauto_direct_noindex','compare'=>'NOT EXISTS'],['key'=>'_zonauto_direct_noindex','value'=>'1','compare'=>'!=']];
        $args['meta_query']=$previous?['relation'=>'AND',$previous,$exclude]:$exclude;
        return $args;
    }
    public static function exclude_home($query): void {
        if (is_admin() || !$query->is_main_query() || !$query->is_home() || $query->is_feed()) return;
        $s=self::sources()['apoc']??[];
        if (empty($s['category']) || !($s['exclude_home']??true)) return;
        $exclude=(array)$query->get('category__not_in');
        $exclude[]=(int)$s['category'];
        $query->set('category__not_in',array_unique($exclude));
    }
    public static function sync_status($new,$old,$post): void {
        if ($post->post_type!=='post' || $new===$old || !get_post_meta($post->ID,'_zonauto_direct_key',true)) return;
        $url=get_post_meta($post->ID,'_zonauto_source_url',true);
        if (!$url) return;
        if ($new==='publish') ZonAuto_Database::mark_posted($url,$post->ID);
        else {
            global $wpdb;
            $wpdb->update($wpdb->prefix.'zonauto_articles',['status'=>$new==='trash'?'trash':'draft','wp_post_id'=>$post->ID],['url_hash'=>hash('sha256',$url)]);
        }
    }
    public static function test(): void {
        if (!current_user_can('manage_options')) wp_die('Forbidden');
        check_admin_referer('zonauto_direct_test');
        $r=self::run(true);
        wp_safe_redirect(add_query_arg('direct_result', 'Imported: '.$r['posted_wp'].'; errors: '.$r['errors'],admin_url('admin.php?page=zonauto-direct'))); exit;
    }
    public static function run(bool $test=false): array {
        $stats=['mode'=>'direct','sources_hit'=>0,'articles_new'=>0,'posted_wp'=>0,'posted_fb'=>0,'errors'=>0];
        $start=microtime(true); $s=self::sources()['apoc']??[];
        if (!$s || (!$test && empty($s['enabled']))) { if ($test) $stats['errors']++; return $stats; }
        if (!class_exists('WP_HTML_Tag_Processor') || !function_exists('simplexml_load_string')) { $stats['errors']++; return $stats; }
        if (!term_exists((int)$s['category'],'category') || !user_can((int)$s['author'],'edit_posts')) { $stats['errors']++; return $stats; }
        if (!add_option('zonauto_direct_lock',time(),'','no')) {
            // Fail closed; an administrator can clear a stale lock after checking no run is active.
            $stats['errors']++;
            return $stats;
        }
        try {
            $response=wp_safe_remote_get('https://apocwire.com/id/rss.xml',['timeout'=>20,'sslverify'=>true,'redirection'=>2,'limit_response_size'=>8388608]);
            if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) throw new RuntimeException('RSS HTTP failure');
            $raw=wp_remote_retrieve_body($response);
            if (stripos($raw,'<!DOCTYPE')!==false || stripos($raw,'<!ENTITY')!==false) throw new RuntimeException('Unsafe XML declaration');
            $xml=simplexml_load_string($raw,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOCDATA|LIBXML_NOERROR|LIBXML_NOWARNING);
            if (!$xml || !isset($xml->channel->item)) throw new RuntimeException('Invalid RSS');
            $stats['sources_hit']=1;
            foreach ($xml->channel->item as $item) {
                if ($stats['posted_wp']>=($test?1:5)) break;
                $url=esc_url_raw(trim((string)$item->link),['https']);
                $title=self::clean_title((string)$item->title);
                if (!$url || strpos($url,'https://')!==0 || !$title || ZonAuto_Database::is_duplicate($url)) continue;
                if (get_posts(['post_type'=>'post','post_status'=>['publish','draft','pending','future','private','trash'],'meta_key'=>'_zonauto_source_url','meta_value'=>$url,'fields'=>'ids','numberposts'=>1])) continue;
                $guid=trim((string)$item->guid);
                $key=hash('sha256','apoc|'.($guid?:$url));
                if (get_posts(['post_type'=>'post','post_status'=>['publish','draft','pending','future','private','trash'],'meta_key'=>'_zonauto_direct_key','meta_value'=>$key,'fields'=>'ids','numberposts'=>1])) continue;
                $encoded=$item->children('http://purl.org/rss/1.0/modules/content/');
                $html=(string)$encoded->encoded;
                // APOC confirms content:encoded is the full article; never use summaries.
                if (!trim(wp_strip_all_tags($html))) { $stats['errors']++; continue; }
                $date=strtotime((string)$item->pubDate);
                if (!$date || $date>time()) { $stats['errors']++; continue; }
                if (!$test && $date < (int)($s['start_at']??0)) continue;
                $html=self::format_release(self::sanitize_release($html));
                if (!trim(wp_strip_all_tags($html))) { $stats['errors']++; continue; }
                $media=$item->children('http://search.yahoo.com/mrss/');
                $image='';
                foreach ($media->content as $m) {
                    $a=$m->attributes();
                    if ((string)$a['medium']==='image' || strpos((string)$a['type'],'image/')===0 || preg_match('/\.(jpe?g|png|webp|gif)(?:\?|$)/i',(string)$a['url'])) {
                        $image=esc_url_raw((string)$a['url'],['https']); break;
                    }
                }
                // Replace existing rel attributes and mark all distributed links sponsored.
                if (!class_exists('WP_HTML_Tag_Processor')) throw new RuntimeException('WordPress 6.2+ required');
                $p=new WP_HTML_Tag_Processor($html);
                while ($p->next_tag('A')) {
                    $rel=preg_split('/\s+/',trim((string)$p->get_attribute('rel')),-1,PREG_SPLIT_NO_EMPTY);
                    $p->set_attribute('rel',implode(' ',array_unique(array_merge($rel,['sponsored','nofollow','noopener']))));
                }
                $html=$p->get_updated_html();
                if (!$image) {
                    $im=new WP_HTML_Tag_Processor($html);
                    if ($im->next_tag('IMG')) $image=esc_url_raw((string)$im->get_attribute('src'),['https']);
                }
                $footer='<p><em>Sumber: <a rel="sponsored nofollow noopener" href="'.esc_url($url).'">APOC Wire</a> — Konten berbayar.</em></p>';
                $body=$html.$footer;
                $id=wp_insert_post(wp_slash(['post_title'=>$title,'post_content'=>$body,'post_status'=>'draft','post_author'=>(int)$s['author'],'post_category'=>[(int)$s['category']],'meta_input'=>['_zonauto_direct_key'=>$key,'_zonauto_source_url'=>$url,'_zonauto_direct_noindex'=>empty($s['index'])?'1':'0','_yoast_wpseo_meta-robots-noindex'=>empty($s['index'])?'1':'0','rank_math_robots'=>empty($s['index'])?['noindex']:[]]]),true);
                if (is_wp_error($id)||!$id) { $stats['errors']++; continue; }
                if (!$image || !self::featured_image($id,$image,$title)) {
                    $stats['errors']++;
                    update_post_meta($id,'_zonauto_direct_image_error','Featured image import failed; review draft.');
                    update_post_meta($id,'_zonauto_direct_image_url',$image);
                } else {
                    // Only remove the inline duplicate after the featured image actually exists.
                    $clean=self::format_release($html,$image).$footer;
                    $updated=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$clean]),true);
                    if (is_wp_error($updated) || !$updated) {
                        $stats['errors']++;
                    } elseif (!$test && !empty($s['publish'])) {
                        $published=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
                        if (is_wp_error($published) || !$published || get_post_status($id)!=='publish') $stats['errors']++;
                    }
                }
                ZonAuto_Database::mark_fetched($url,'APOC Wire',$title,'direct');
                if (get_post_status($id)==='publish') ZonAuto_Database::mark_posted($url,$id);
                else {
                    global $wpdb;
                    $wpdb->update($wpdb->prefix.'zonauto_articles',['status'=>'draft','wp_post_id'=>$id],['url_hash'=>hash('sha256',$url)]);
                }
                $stats['articles_new']++; $stats['posted_wp']++;
            }
        } catch (Throwable $e) {
            $stats['errors']++; $stats_error=$e->getMessage(); error_log('[ZonAuto Direct] '.$stats_error);
        } finally {
            delete_option('zonauto_direct_lock');
            $stats['duration_sec']=round(microtime(true)-$start,2);
            ZonAuto_Database::log_run($stats);
            update_option('zonauto_direct_last_run',array_merge($stats,['at'=>current_time('mysql'),'test'=>$test,'message'=>$stats_error??'']),false);
        }
        return $stats;
    }
    public static function clean_title(string $title): string {
        $title=html_entity_decode($title,ENT_QUOTES|ENT_HTML5,'UTF-8');
        $title=sanitize_text_field($title);
        $title=preg_replace('/[\[\]【】［］]/u','',$title);
        return trim(preg_replace('/\s+/u',' ',$title));
    }
    private static function image_key(string $url): string {
        $parts=parse_url(trim(html_entity_decode($url,ENT_QUOTES|ENT_HTML5,'UTF-8')));
        if (!$parts || empty($parts['host']) || empty($parts['path'])) return '';
        // Preserve path case and query: distinct resources must not be removed.
        return strtolower($parts['host']).($parts['port']??'').$parts['path'].(isset($parts['query'])?'?'.$parts['query']:'');
    }
    public static function format_release(string $html,string $featured=''): string {
        if (!class_exists('DOMDocument')) return $html;
        $doc=new DOMDocument('1.0','UTF-8');
        $old=libxml_use_internal_errors(true);
        try {
            if (!$doc->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>',LIBXML_NONET)) return $html;
            $xp=new DOMXPath($doc);
            $headings=[];
            foreach ($xp->query('//body//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::p or self::div]') as $node) {
                $tag=strtolower($node->nodeName);
                $txt=trim($node->textContent);
                $marked=preg_match('/^[■▪◼●•◆▼▽▶►【]\s*/u',$txt);
                // Only short marker-led blocks, or standalone bold paragraphs, count as headings.
                $bold=false;
                if ($tag==='p') {
                    $elements=0; $other=false;
                    foreach ($node->childNodes as $child) {
                        if ($child instanceof DOMElement) {
                            $elements++;
                            if (!in_array(strtolower($child->tagName),['b','strong'],true)) $other=true;
                        } elseif (trim($child->textContent)!=='') $other=true;
                    }
                    $bold=$elements===1 && !$other;
                }
                if (preg_match('/^h[1-6]$/',$tag) || (($marked || $bold) && strlen($txt)<=300 && !$xp->query('.//img|.//br|.//p|.//div|.//ul|.//ol|.//table|.//figure|.//a',$node)->length)) $headings[]=$node;
            }
            foreach ($headings as $node) {
                if (!$node->parentNode) continue;
                $p=$doc->createElement('p');
                $h=$doc->createElement('strong');
                $p->appendChild($h);
                // Move markup, not plain text, to preserve emphasis and links.
                while ($node->firstChild) $h->appendChild($node->firstChild);
                $texts=$xp->query('.//text()',$h);
                foreach ($texts as $t) {
                    if (trim($t->nodeValue)==='') continue;
                    $t->nodeValue=preg_replace('/^\s*[■▪◼●•◆▼▽▶►]+\s*/u','',$t->nodeValue);
                    break;
                }
                foreach ($texts as $t) {
                    $t->nodeValue=str_replace(['【','】'],'',$t->nodeValue);
                }
                $node->parentNode->replaceChild($p,$node);
            }
            if ($featured!=='') {
                $img=$xp->query('//body//img')->item(0);
                $key=self::image_key($featured);
                if ($img && $key!=='' && self::image_key($img->getAttribute('src'))===$key) {
                    $parent=$img->parentNode;
                    $parent->removeChild($img);
                    // Remove empty wrappers only, never accompanying text or another image.
                    while ($parent instanceof DOMElement && in_array(strtolower($parent->tagName),['a','p','div','span','figure','picture'],true) && trim($parent->textContent)==='' && !$xp->query('.//img|.//video|.//iframe|.//source',$parent)->length) {
                        $next=$parent->parentNode;
                        if (!$next) break;
                        $next->removeChild($parent); $parent=$next;
                    }
                }
            }
            $body=$doc->getElementsByTagName('body')->item(0);
            if (!$body) return $html;
            $out='';
            foreach ($body->childNodes as $node) $out.=$doc->saveHTML($node);
            // DOM decodes entities; restore shortcode protection after serialization.
            return str_replace(['[',']'],['&#91;','&#93;'],$out);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }
    public static function sanitize_release(string $html): string {
        // Remove executable embeds, forms, scripts and styles. Preserve article structure.
        $html=preg_replace('~<(script|style|iframe|object|embed|form|svg|math)\b[^>]*>.*?</\1\s*>~is','',$html);
        $allowed=wp_kses_allowed_html('post');
        foreach (['script','style','iframe','object','embed','form','input','button','textarea','select','svg','math','video','audio'] as $tag) unset($allowed[$tag]);
        foreach ($allowed as &$attributes) {
            unset($attributes['style'],$attributes['class'],$attributes['id']);
        }
        unset($attributes);
        $html=wp_kses($html,$allowed,['https','http','mailto','tel']);
        $html=preg_replace('~<!--.*?-->~s','',$html);
        // Shortcodes can execute in text and attributes; HTML entities preserve display.
        $html=str_replace(['[',']'],['&#91;','&#93;'],$html);
        return $html;
    }
    private static function featured_image(int $id,string $url,string $title): bool {
        if (!wp_http_validate_url($url) || strpos($url,'https://')!==0) return false;
        require_once ABSPATH.'wp-admin/includes/file.php';
        require_once ABSPATH.'wp-admin/includes/media.php';
        require_once ABSPATH.'wp-admin/includes/image.php';
        $tmp=wp_tempnam('zonauto-direct-image');
        if (!$tmp) return false;
        $compressed='';
        try {
            $res=wp_safe_remote_get($url,['timeout'=>20,'sslverify'=>true,'redirection'=>2,'stream'=>true,'filename'=>$tmp,'limit_response_size'=>8388609]);
            if (is_wp_error($res) || wp_remote_retrieve_response_code($res)!==200 || filesize($tmp)>8388608) return false;
            $mime=wp_get_image_mime($tmp);
            $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??'';
            if (!$ext) return false;
            $size=@getimagesize($tmp);
            if (!$size || $size[0]*$size[1]>25000000) return false;
            $named=$tmp.'.'.$ext;
            if (!rename($tmp,$named)) return false;
            $tmp=$named;
            $upload=$tmp;
            if (filesize($tmp)>self::FEATURED_MAX_BYTES) {
                if ($mime==='image/gif') return false; // preserve animated originals, hold oversized GIF for review
                // Preserve aspect ratio; never upload a file over the editorial limit.
                $editor=wp_get_image_editor($tmp);
                if (is_wp_error($editor)) return false;
                $compressed=wp_tempnam('zonauto-direct-compressed');
                if (!$compressed) return false;
                // JPEG for photographic JPEG sources; WebP for other formats if supported.
                $target=($mime==='image/jpeg')?'image/jpeg':'image/webp';
                if (!wp_image_editor_supports(['mime_type'=>$target])) return false;
                $ext=($target==='image/jpeg')?'jpg':'webp';
                $base=$compressed;
                $compressed=$base.'.'.$ext;
                @unlink($base);
                $dim=$editor->get_size();
                if (max($dim['width'],$dim['height'])>1600 && is_wp_error($editor->resize(1600,1600,false))) return false;
                $ok=false;
                foreach ([85,75,65,55,45,35,30,25] as $quality) {
                    $q=$editor->set_quality($quality);
                    if (is_wp_error($q)) return false;
                    $saved=$editor->save($compressed,$target);
                    if (is_wp_error($saved) || $saved['path']!==$compressed) {
                        if (!is_wp_error($saved) && !empty($saved['path'])) @unlink($saved['path']);
                        return false;
                    }
                    clearstatcache(true,$compressed);
                    if (is_file($compressed) && filesize($compressed)>0 && filesize($compressed)<=self::FEATURED_MAX_BYTES) { $ok=true; break; }
                    if ($quality<=55) {
                        $dim=$editor->get_size();
                        $w=max(1,(int)floor($dim['width']*0.8));
                        $h=max(1,(int)floor($dim['height']*0.8));
                        if (is_wp_error($editor->resize($w,$h,false))) return false;
                    }
                }
                if (!$ok) return false;
                $upload=$compressed;
            }
            clearstatcache(true,$upload);
            if (!is_file($upload) || filesize($upload)>self::FEATURED_MAX_BYTES) return false;
            $file=['name'=>'apoc-'.substr(hash('sha256',$url),0,20).'.'.$ext,'tmp_name'=>$upload];
            $attachment=media_handle_sideload($file,$id,'Foto: APOC Wire',['post_excerpt'=>'Foto: APOC Wire']);
            if (is_wp_error($attachment)) return false;
            $attached=get_attached_file($attachment);
            if (!$attached || !is_file($attached) || filesize($attached)>self::FEATURED_MAX_BYTES) {
                wp_delete_attachment($attachment,true);
                return false;
            }
            if (!set_post_thumbnail($id,$attachment)) { wp_delete_attachment($attachment,true); return false; }
            return true;
        } finally {
            if (is_file($tmp)) @unlink($tmp);
            if ($compressed && is_file($compressed)) @unlink($compressed);
        }
    }
    public static function rank_robots(array $robots): array {
        if (is_singular('post') && get_post_meta(get_queried_object_id(),'_zonauto_direct_noindex',true)==='1') {
            unset($robots['noindex']); $robots['index']='noindex';
        }
        return $robots;
    }
    public static function robots(array $robots): array {
        if (is_singular('post') && get_post_meta(get_queried_object_id(),'_zonauto_direct_noindex',true)==='1') {
            unset($robots['index']); $robots['noindex']=true;
        }
        return $robots;
    }
}
