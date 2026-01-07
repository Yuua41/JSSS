<?php

// DB接続
$dbn ='mysql:dbname=gs_php_db;charset=utf8mb4;port=3306;host=localhost';
$user = 'root';
$pwd = '';

try {
  $pdo = new PDO($dbn, $user, $pwd);
} catch (PDOException $e) {
  echo json_encode(["db error" => "{$e->getMessage()}"]);
  exit();
}

// ---------------------------------------------------------
// ノンブルのズレ補正
// ---------------------------------------------------------
$page_offsets = [
    'RealBk3'  => 5,  
    'RealBk2'  => 7, 
    'RealBk1'  => 13, 
    'NewReal1' => 15,
    'NewReal2' => 12,
    'NewReal3' => 10,
    'Library'  => 4,
    'JazzFake' => -1,    
    'JazzLTD'  => 7,
    'EvansBk'  => 3, 
    'Colorado' => 3,  
];

// 検索キーワードの取得
$search_word = isset($_GET['search']) ? $_GET['search'] : '';

$result = [];
$output = "";

if ($search_word !== '') {
  
  $search_word_kanized = mb_convert_kana($search_word, 's');
  $search_words = preg_split('/\s+/', $search_word_kanized, -1, PREG_SPLIT_NO_EMPTY);
  
  $where_clauses = [];
  foreach ($search_words as $index => $word) {
    $where_clauses[] = "UPPER(song_title) LIKE UPPER(:word{$index})";
  }
  // sql側検索ABC順
  $sql = "SELECT * FROM score_list WHERE " . implode(' AND ', $where_clauses) . " ORDER BY song_title ASC";
  
  $stmt = $pdo->prepare($sql);

  foreach ($search_words as $index => $word) {
    $stmt->bindValue(":word{$index}", "%{$word}%", PDO::PARAM_STR);
  }

  try {
    $status = $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    echo json_encode(["sql error" => "{$e->getMessage()}"]);
    exit();
  }

  if (count($result) > 0) {
    foreach ($result as $record) {
      $book_name = $record["book"];
      $book_filename = $book_name . ".pdf";
      $file_path = "score_combo/" . $book_filename;
      
      $db_page = intval($record["page"]);
      $offset  = isset($page_offsets[$book_name]) ? $page_offsets[$book_name] : 0;
      $pdf_page = $db_page + $offset;
      // ページのズレ調整
      
      if (file_exists($file_path)) {
        $url_filename = rawurlencode($book_name) . ".pdf";
        $pdf_url = "score_combo/{$url_filename}#page={$pdf_page}";
        $output .= "
          <tr class='clickable-row' data-url='{$pdf_url}'>
            <td>" . htmlspecialchars($record["song_title"]) . "</td>
            <td>" . htmlspecialchars($record["book"]) . "</td>
            <td>" . htmlspecialchars($record["page"]) . "</td>

          </tr>
        ";
      } else {
        $output .= "
          <tr>
            <td>" . htmlspecialchars($record["song_title"]) . "</td>
            <td>" . htmlspecialchars($record["book"]) . "</td>
            <td>" . htmlspecialchars($record["page"]) . "</td>
          </tr>
        ";
      }
    }
  } else {
    $output = "<tr><td colspan='4'>一致する曲は見つかりませんでした。</td></tr>";
  }
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jazz Standard Score Searcher</title>
  <style>
    body {margin: 20px;}
    .search-area { background: #f8f9fa; padding: 20px; border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 30px; }
    fieldset { border: none; padding: 0; }
    legend { font-weight: bold; margin-bottom: 10px; color: #2c3e50; }
    input[type="text"] { padding: 8px; width: 300px; border: 1px solid #ccc; border-radius: 4px; }
    button { padding: 8px 20px; background-color: #2c3e50; color: white; border: none; border-radius: 4px; cursor: pointer; }
    button:hover { background-color: #34495e; }
    .clear-link { margin-left: 10px; color: #666; text-decoration: none; font-size: 0.9em; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #2c3e50; color: white; position: sticky; top: 0; }
    /* ヘッダー固定する */
    tbody tr:nth-child(even) { background-color: #f2f2f2; }
    /* 追加した行の偶数番目を見やすく */
    .clickable-row {
      cursor: pointer;
    }
    .clickable-row:hover {
      background-color: #d1ecf1 !important; 
    }
  </style>
</head>
<body>
  <h1>Jazz Standard Score Searcher</h1>
  <div class="search-area">
    <form action="score_read.php" method="GET">
      <fieldset>
        <div>
          <input type="text" name="search" value="<?= htmlspecialchars($search_word) ?>" placeholder="例: no greater love" autofocus>
          <button type="submit">検索</button>
          <?php if($search_word !== ''): ?>
            <a href="score_read.php" class="clear-link">リセット</a>
          <?php endif; ?>
        </div>
      </fieldset>
    </form>
  </div>
  <?php if ($search_word !== ''): ?>
    <p>「<?= htmlspecialchars($search_word) ?>」の検索結果: <?= count($result) ?> 件</p>
  <?php endif; ?>
  <table>
    <thead>
      <tr>
        <th>Title</th>
        <th>Book</th>
        <th>Page</th>
      </tr>
    </thead>
    <tbody>
      <?= $output ?>
    </tbody>
  </table>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // clickable-rowの行をクリック
      const rows = document.querySelectorAll('.clickable-row');
      
      rows.forEach(row => {
        row.addEventListener('click', () => {
          //　PDFのURLを取得
          const url = row.getAttribute('data-url');
          if (url) {
            // 新しいタブで開く
            window.open(url, '_blank', 'noopener noreferrer');
          }
        });
      });
    });
  </script>
</body>
</html>