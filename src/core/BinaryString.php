<?php

declare(strict_types=1);

namespace kuiper\jsonrpc\core;

use kuiper\serializer\BinaryString as SerializerBinaryString;

/**
 * v0.8 的二进制字符串 DTO，v0.9 由 kuiper\serializer\BinaryString 取代
 * （新增 getData()，json/base64 编码行为一致）。
 *
 * 保留同名类让存量 DTO（继承或类型标注本类的）无需改动；
 * 取值方法统一用 getData()，__toString() 由父类提供。
 */
class BinaryString extends SerializerBinaryString
{
}
