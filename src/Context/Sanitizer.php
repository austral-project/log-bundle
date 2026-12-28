<?php

/*
 * This file is part of the Austral Log Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\LogBundle\Context;

/**
 * Austral Sanitizer.
 *
 * Turns any value into a value that can be saved in JSON, without the sensitive data: the value of a key whose
 * name looks sensitive (password, token, cookie, authorization...) is replaced by "***", whatever its depth.
 * The parameters of the URLs found in the strings (Referer header, URL of the extra...) follow the same rule.
 * Objects are replaced by their class, long strings are cut, the depth and the number of items are limited.
 *
 * The messages themselves are not sanitized: a message that contains a secret keeps it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Sanitizer
{
  public const string MASK = '***';

  private const string SENSITIVE_KEY = '/pass|pwd|secret|token|authori[sz]ation|bearer|cookie|session|csrf|hash(?!tag)|api[-_]?key|credential|private[-_]?key|php[-_]auth|signature|iban|card[-_]?number|cvv|cvc/i';

  private const string URL_PARAMETER = '/(?:[?&#]|%3F|%26|%23)([^\s?&#="<>%]*+(?:%(?!3F|26|23|3D)[^\s?&#="<>%]*+)*+)(=|%3D)/i';

  private const string URL_PARAMETER_VALUE = '/\G[^\s&#"<>]*+/';

  private const string ENCODED_URL_PARAMETER_VALUE = '/\G[^\s&#"<>%]*+(?:%(?!26|23)[^\s&#"<>%]*+)*+/i';

  private const int MAX_DEPTH = 6;

  private const int MAX_ITEMS = 100;

  private const int MAX_STRING = 2000;

  /**
   * Sanitizer constructor
   *
   * @param int $maxDepth
   * @param int $maxItems
   * @param int $maxString
   */
  public function __construct(
    private readonly int $maxDepth = self::MAX_DEPTH,
    private readonly int $maxItems = self::MAX_ITEMS,
    private readonly int $maxString = self::MAX_STRING,
  ) {
  }

  /**
   * isSensitiveKey
   *
   * @param string $key
   *
   * @return bool
   */
  public function isSensitiveKey(string $key): bool
  {
    return 1 === preg_match(self::SENSITIVE_KEY, $key);
  }

  /**
   * sanitize
   *
   * @param array<array-key, mixed> $values
   * @param array<string, string>   $masks  Texts replaced in the strings, before they are cut: text => masked text
   *
   * @return array<array-key, mixed>
   */
  public function sanitize(array $values, array $masks = []): array
  {
    $sanitized = $this->value($values, 0, $masks);

    return \is_array($sanitized) ? $sanitized : [];
  }

  /**
   * truncate
   * The value in valid UTF-8 (invalid bytes replaced: json_encode() and PostgreSQL refuse them), cut when it is too
   * long.
   *
   * @param string $value
   *
   * @return string
   */
  public function truncate(string $value): string
  {
    $value = mb_scrub($value, 'UTF-8');
    if (mb_strlen($value) <= $this->maxString)
    {
      return $value;
    }

    return mb_substr($value, 0, $this->maxString).'… ['.(mb_strlen($value) - $this->maxString).' more characters]';
  }

  /**
   * value
   *
   * @param mixed                 $value
   * @param int                   $depth
   * @param array<string, string> $masks
   *
   * @return mixed
   */
  private function value(mixed $value, int $depth, array $masks): mixed
  {
    return match (true)
    {
      null === $value, \is_bool($value), \is_int($value) => $value,
      \is_float($value) => is_finite($value) ? $value : (string) $value,
      \is_string($value) => $this->truncate($this->maskUrlParameters(strtr($value, $masks))),
      \is_array($value) => $this->array($value, $depth, $masks),
      $value instanceof \UnitEnum => $value::class.'::'.$value->name,
      $value instanceof \DateTimeInterface => $value->format(\DATE_ATOM),
      $value instanceof \Throwable => $value::class,
      \is_object($value) => 'object('.$value::class.')',
      default => get_debug_type($value),
    };
  }

  /**
   * maskUrlParameters
   * The string with the value of the sensitive parameters of its URLs masked, in the query and in the fragment. The
   * string is read byte by byte: it can be invalid UTF-8.
   * A URL encoded in a parameter (?next=https%3A%2F%2F...) is read too, but not one that is encoded several times.
   *
   * @param string $value
   *
   * @return string
   */
  private function maskUrlParameters(string $value): string
  {
    $masked = '';
    $position = 0;
    while (1 === preg_match(self::URL_PARAMETER, $value, $matches, \PREG_OFFSET_CAPTURE, $position))
    {
      $start = $matches[0][1] + \strlen($matches[0][0]);
      $masked .= substr($value, $position, $start - $position);
      $position = $start;
      if ($this->isSensitiveKey(rawurldecode($matches[1][0])))
      {
        $pattern = '=' === $matches[2][0] ? self::URL_PARAMETER_VALUE : self::ENCODED_URL_PARAMETER_VALUE;
        preg_match($pattern, $value, $parameterValue, 0, $start);
        $masked .= self::MASK;
        $position += \strlen($parameterValue[0] ?? '');
      }
    }

    return $masked.substr($value, $position);
  }

  /**
   * array
   *
   * @param array<array-key, mixed> $values
   * @param int                     $depth
   * @param array<string, string>   $masks
   *
   * @return array<array-key, mixed>|string
   */
  private function array(array $values, int $depth, array $masks): array|string
  {
    if ($depth >= $this->maxDepth)
    {
      return 'array('.\count($values).')';
    }
    $sanitized = [];
    $count = 0;
    foreach ($values as $key => $value)
    {
      if (++$count > $this->maxItems)
      {
        $sanitized['…'] = (\count($values) - $this->maxItems).' more items';
        break;
      }
      $sanitized[$key] = \is_string($key) && $this->isSensitiveKey($key) ? self::MASK : $this->value($value, $depth + 1, $masks);
    }

    return $sanitized;
  }
}
