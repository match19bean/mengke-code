<?php

namespace App\Traits;

trait EnumToArray
{
    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * @return list<int|string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<int|string, string>
     */
    public static function array(string $name = 'name'): array
    {
        /** @var array<int|string, string> $combination */
        $combination = array_combine(self::values(), self::names());

        return $combination;
        //        $class = Str::remove('App\Enums\\', get_called_class());
        //        $class = rtrim($class, 'Enum');
        //        $model = 'App\Models\\'. rtrim($class, 's');
        //        return (new $model())->orderBy('id')->pluck($name, 'id')->toArray();
    }

    /**
     * @return array<int|string, string>
     */
    public static function labelArray(): array
    {
        $array = [];
        $class = get_called_class();
        foreach (self::array() as $key => $name) {
            $array[$key] = constant($class .'::'. $name)->getLabel();
        }
        return $array;
    }

    /**
     * @return array<string, int|string>
     */
    public static function valueArray(): array
    {
        $array = [];
        foreach (self::array() as $key => $name) {
            $array[$name] = $key;
        }
        return $array;
    }
}
