<?php
class CatalogValidator {
  public static function validateProduct(array $input, CatalogRepository $repo) {
    $errors = ['nom' => '', 'category_id' => '', 'prix' => ''];
    $name = self::stringValue($input['nom'] ?? '');
    $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
    $price = filter_var($input['prix'] ?? null, FILTER_VALIDATE_INT);

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
    if ($categoryId === false || $categoryId < 1 || !$repo->categoryExists($categoryId)) $errors['category_id'] = 'Choisissez une catégorie valide.';
    if ($price === false || $price < 0) $errors['prix'] = 'Le prix doit être un nombre entier positif ou nul.';

    $values = [
      'nom' => $name,
      'category_id' => $categoryId === false ? '' : $categoryId,
      'prix' => $price === false ? self::stringValue($input['prix'] ?? '') : $price,
    ];
    return ['ok' => self::isValid($errors), 'errors' => $errors, 'values' => $values];
  }

  public static function validateOrder(array $input, CatalogRepository $repo) {
    $errors = ['customer_id' => '', 'statut' => '', 'items' => ''];
    $customerId = filter_var($input['customer_id'] ?? null, FILTER_VALIDATE_INT);
    $status = self::stringValue($input['statut'] ?? '');
    $productIds = is_array($input['product_ids'] ?? null) ? array_values($input['product_ids']) : [];
    $quantities = is_array($input['quantities'] ?? null) ? array_values($input['quantities']) : [];
    $lines = [];
    $seenProducts = [];

    if ($customerId === false || $customerId < 1 || !$repo->customerExists($customerId)) $errors['customer_id'] = 'Choisissez un client valide.';
    if (!in_array($status, ['en_cours', 'payee', 'annulee'], true)) $errors['statut'] = 'Choisissez un statut valide.';
    if (!$productIds || count($productIds) !== count($quantities) || count($productIds) > 50) {
      $errors['items'] = 'Ajoutez entre 1 et 50 lignes de produits.';
    } else {
      foreach ($productIds as $index => $rawProductId) {
        $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantities[$index], FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1 || !$repo->productExists($productId)) {
          $errors['items'] = 'Chaque ligne doit contenir un produit valide.';
          continue;
        }
        if ($quantity === false || $quantity < 1 || $quantity > 9999) {
          $errors['items'] = 'Les quantités doivent être comprises entre 1 et 9 999.';
          continue;
        }
        if (isset($seenProducts[$productId])) {
          $errors['items'] = 'Un même produit ne peut apparaître qu’une fois.';
          continue;
        }
        $seenProducts[$productId] = true;
        $lines[] = ['product_id' => $productId, 'quantity' => $quantity];
      }
    }

    $values = [
      'customer_id' => $customerId === false ? '' : $customerId,
      'statut' => $status,
      'lines' => self::submittedLines($productIds, $quantities),
    ];
    return [
      'ok' => self::isValid($errors),
      'errors' => $errors,
      'values' => $values,
      'data' => ['customer_id' => $values['customer_id'], 'statut' => $status, 'lines' => $lines],
    ];
  }

  private static function submittedLines(array $productIds, array $quantities) {
    $lines = [];
    foreach ($productIds as $index => $productId) {
      $lines[] = [
        'product_id' => self::stringValue($productId),
        'quantity' => self::stringValue($quantities[$index] ?? ''),
      ];
    }
    return $lines ?: [['product_id' => '', 'quantity' => '1']];
  }

  private static function stringValue($value) {
    return is_scalar($value) ? trim((string)$value) : '';
  }

  private static function isValid(array $errors) {
    foreach ($errors as $message) {
      if ($message !== '') return false;
    }
    return true;
  }
}