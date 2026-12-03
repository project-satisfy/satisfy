<?php

namespace Playbloom\Webhook;

use Playbloom\Model\RepositoryInterface;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;

class BitbucketWebhook extends AbstractWebhook
{
    // curl -s https://ip-ranges.atlassian.com/ | jq -r '.items[] | select((.product | index("bitbucket")) and (.direction | index("egress"))) | .cidr | @sh' | sort -h
    // +localhost for test purposes
    private const array TRUESTED_CIDR = [
        '127.0.0.1',
        '104.192.136.0/21',
        '104.192.137.0/24',
        '104.192.137.240/28',
        '104.192.140.0/24',
        '104.192.140.240/28',
        '104.192.142.0/24',
        '104.192.142.240/28',
        '104.192.143.0/24',
        '104.192.143.240/28',
        '13.200.41.128/25',
        '13.236.8.224/28',
        '13.52.5.96/28',
        '174.129.205.191/32',
        '18.136.214.96/28',
        '18.184.99.224/28',
        '18.185.129.8/32',
        '18.234.32.224/28',
        '18.246.31.224/28',
        '185.166.140.0/22',
        '185.166.142.0/24',
        '185.166.142.240/28',
        '185.166.143.0/24',
        '185.166.143.240/28',
        '2401:1d80:3000::/36',
        '2401:1d80:3204:3::/64',
        '2401:1d80:3204:4::/64',
        '2401:1d80:3204:5::/64',
        '2401:1d80:3208:3::/64',
        '2401:1d80:3208:4::/64',
        '2401:1d80:3208:5::/64',
        '2401:1d80:3210:3::/64',
        '2401:1d80:3210:4::/64',
        '2401:1d80:3210:5::/64',
        '2401:1d80:3214:3::/64',
        '2401:1d80:3214:4::/64',
        '2401:1d80:3214:5::/64',
        '2401:1d80:321c:3::/64',
        '2401:1d80:321c:4::/64',
        '2401:1d80:321c:5::/64',
        '2401:1d80:3224:3::/64',
        '2401:1d80:3224:4::/64',
        '2401:1d80:3224:5::/64',
        '2406:da18:809:e04::/64',
        '2406:da18:809:e05::/64',
        '2406:da18:809:e06::/64',
        '2406:da1c:1e0:a204::/64',
        '2406:da1c:1e0:a205::/64',
        '2406:da1c:1e0:a206::/64',
        '2600:1f14:824:304::/64',
        '2600:1f14:824:305::/64',
        '2600:1f14:824:306::/64',
        '2600:1f18:2146:e304::/64',
        '2600:1f18:2146:e305::/64',
        '2600:1f18:2146:e306::/64',
        '2600:1f1c:cc5:2304::/64',
        '2600:1f1c:cc5:2305::/64',
        '2a05:d014:f99:dd04::/64',
        '2a05:d014:f99:dd05::/64',
        '2a05:d014:f99:dd06::/64',
        '2a05:d018:34d:5804::/64',
        '2a05:d018:34d:5805::/64',
        '2a05:d018:34d:5806::/64',
        '3.208.100.243/32',
        '3.216.235.48/32',
        '3.221.151.112/32',
        '34.196.8.197/32',
        '34.199.54.113/32',
        '34.216.18.129/32',
        '34.218.156.209/32',
        '34.218.168.212/32',
        '34.231.96.243/32',
        '34.232.119.183/32',
        '34.232.25.90/32',
        '34.233.65.54/32',
        '34.236.25.177/32',
        '35.155.178.254/32',
        '35.160.177.10/32',
        '35.171.175.212/32',
        '44.194.7.14/32',
        '44.199.127.226/32',
        '44.199.3.254/32',
        '44.199.45.64/32',
        '44.216.119.79/32',
        '52.202.195.162/32',
        '52.203.14.55/32',
        '52.204.96.37/32',
        '52.205.184.192/32',
        '52.215.192.224/28',
        '52.29.151.190/32',
        '52.41.219.63/32',
        '52.54.90.98/32',
        '52.59.89.40/32',
        '52.72.137.240/32',
    ];

    protected function getRepository(Request $request): RepositoryInterface
    {
        $content = json_decode($request->getContent(), true);
        if (isset($content['data'])) {
            $content = $content['data'];
        }
        $repository = $content['repository'] ?? [];
        $fullName = $repository['full_name'] ?? null;
        if (empty($fullName)) {
            throw new \InvalidArgumentException('Invalid request data');
        }

        $urls = [
            sprintf('#^https://bitbucket\.org/%s\.git$#', $fullName),
            // https://community.atlassian.com/forums/discussion/3234032/upcoming-change-to-bitbucket-cloud-ssh-access-move-from-bitbucket-org-to-ssh-bitbucket-org
            sprintf('#^git@(?:ssh\.)?bitbucket\.org:%s\.git$#', $fullName),
            sprintf('#^ssh://git@(?:ssh\.)?bitbucket\.org/%s\.git$#', $fullName),
            sprintf('#^ssh://hg@bitbucket\.org/%s$#', $fullName),
        ];
        $repository = $this->findRepository($urls);
        if (!$repository) {
            throw new \InvalidArgumentException('Cannot find specified repository');
        }

        return $repository;
    }

    protected function validate(Request $request): void
    {
        $ip = $request->getClientIp();

        if (!IpUtils::checkIp($ip, self::TRUESTED_CIDR)) {
            throw new \InvalidArgumentException('Client IP address is not trusted');
        }
    }
}
