<?php

namespace Database\Seeders;

/**
 * Adds the live channels of our own playlist from data/playlist-channels.json, in the same safe way as ChannelSeeder.
 */
class PlaylistChannelSeeder extends ChannelSeeder
{
    protected const string CHANNELS_FILE = 'playlist-channels.json';
}
