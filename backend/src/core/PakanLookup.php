<?php

class PakanLookup
{
    public static function stages(): array
    {
        return [
            [
                '$lookup' => [
                    'from' => 'pakan',
                    'localField' => 'id_pakan',
                    'foreignField' => '_id',
                    'as' => 'pakan',
                ],
            ],
            [
                '$addFields' => [
                    'nama_pakan' => [
                        '$ifNull' => [
                            ['$arrayElemAt' => ['$pakan.nama_pakan', 0]],
                            '',
                        ],
                    ],
                ],
            ],
            ['$project' => ['pakan' => 0]],
        ];
    }
}
